<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\{Database, StudyWrite};
use DomainException;
use PDO;

final class LearningRepository
{
    public function find(int $user, int $id): ?array
    {
        $q = Database::connection()->prepare("SELECT r.*, t.name AS topic_name FROM study_records r
            LEFT JOIN topics t ON t.id=r.topic_id WHERE r.user_id=? AND r.id=? AND r.entry_kind<>'time'");
        $q->execute([$user, $id]);
        return $q->fetch() ?: null;
    }

    public function save(int $user, ?int $id, array $data, string $key, ?int $revision = null, ?string $fingerprint = null): int
    {
        return StudyWrite::run($user, $id ? 'learning_update' : 'learning_add', $key, function (PDO $db) use ($user, $id, $data, $revision) {
            $old = $id === null ? null : $this->find($user, $id);
            $data['resource_id'] ??= null;
            if ($data['resource_id'] !== null) {
                $book = (new LibraryRepository())->find($user, $data['resource_id']);
                if (!$book || ($book['archived'] && (int) ($old['resource_id'] ?? 0) !== (int) $book['id'])) {
                    throw new DomainException('Kaynağı yeniden seç. Kitaplık değişmiş olabilir.');
                }
            }
            $fields = ['resource_id','entry_kind','studied_on','topic_id','title','actual_minutes','note','resource','question_count',
                'correct_answers','wrong_answers','blank_answers','video_title','video_url','teacher'];
            $values = array_map(static fn ($field) => $data[$field], $fields);
            if ($id !== null) {
                if (!$old || $old['entry_kind'] !== $data['entry_kind']) {
                    throw new DomainException('Kayıt değişmiş veya silinmiş. Günlüğünü yenile.');
                }
                if ($revision!==null && $revision!==(int)$old['revision']) {
                    throw new DomainException('Kayıt güncellendi. Son halini açıp tekrar dene.');
                }
                $set = implode('=?, ', $fields) . '=?';
                $db->prepare("UPDATE study_records SET $set, revision=revision+1 WHERE user_id=? AND id=?")
                    ->execute([...$values, $user, $id]);
                return $id;
            }
            $columns = implode(',', $fields);
            $params = implode(',', array_fill(0, count($fields), '?'));
            $db->prepare("INSERT INTO study_records (user_id,$columns) VALUES (?,$params)")
                ->execute([$user, ...$values]);
            return (int) $db->lastInsertId();
        },$fingerprint);
    }

    public function remove(int $user, int $id, ?int $revision = null, ?string $key = null, ?string $fingerprint = null): void
    {
        StudyWrite::run($user, 'learning_delete', $key, function (PDO $db) use ($user, $id, $revision) {
            if ($revision!==null && (int)($this->find($user,$id)['revision'] ?? 0)!==$revision) {
                throw new DomainException('Kayıt güncellendi. Silmeden önce son halini kontrol et.');
            }
            $q = $db->prepare("DELETE FROM study_records WHERE user_id=? AND id=? AND entry_kind<>'time'");
            $q->execute([$user, $id]);
            return $q->rowCount() ? $id : 0;
        },$fingerprint);
    }
}
