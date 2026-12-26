<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\{Database, StudyWrite};
use DomainException;
use PDO;
use PDOException;

final class LibraryRepository
{
    public const KINDS = ['book'=>'Kitap', 'tests'=>'Test seti', 'videos'=>'Video serisi'];
    public const UNITS = ['page'=>'sayfa','test'=>'test','video'=>'video'];

    public function all(int $user, bool $archived): array
    {
        $q = Database::connection()->prepare('SELECT l.*, t.name AS topic_name, s.name AS subject_name, s.exam_type,
            (SELECT COUNT(*) FROM study_records r WHERE r.user_id=l.user_id AND r.resource_id=l.id) AS entries
            FROM learning_resources l LEFT JOIN topics t ON t.id=l.topic_id LEFT JOIN subjects s ON s.id=t.subject_id
            WHERE l.user_id=? AND l.archived=? ORDER BY l.updated_at DESC, l.id DESC');
        $q->execute([$user, (int) $archived]);
        return $q->fetchAll();
    }

    public function choices(int $user, ?int $linked): array
    {
        $q = Database::connection()->prepare('SELECT id,name,edition,kind,topic_id,archived FROM learning_resources
            WHERE user_id=? AND (archived=0 OR id=?) ORDER BY name,edition');
        $q->execute([$user,$linked]);
        return array_column($q->fetchAll(), null, 'id');
    }

    public function find(int $user, int $id): ?array
    {
        $q = Database::connection()->prepare('SELECT l.*, t.name AS topic_name FROM learning_resources l
            LEFT JOIN topics t ON t.id=l.topic_id WHERE l.user_id=? AND l.id=?');
        $q->execute([$user,$id]);
        return $q->fetch() ?: null;
    }

    public function save(int $user, ?int $id, array $data, string $key): int
    {
        try {
            return StudyWrite::run($user, 'library_save', $key, function (PDO $db) use ($user,$id,$data) {
                $fields = ['kind','name','edition','topic_id','unit','total_units','completed_units','link','private_note'];
                $values = array_map(static fn ($field) => $data[$field], $fields);
                if ($id !== null) {
                    $old = $this->find($user, $id);
                    if (!$old || $old['archived']) throw new DomainException('Kaynak artık kitaplığında değil.');
                    $set = implode('=?, ', $fields) . '=?';
                    $db->prepare("UPDATE learning_resources SET $set WHERE user_id=? AND id=?")
                        ->execute([...$values, $user, $id]);
                    return $id;
                }
                $columns = implode(',', $fields);
                $params = implode(',', array_fill(0,count($fields),'?'));
                $db->prepare("INSERT INTO learning_resources (user_id,$columns) VALUES (?,$params)")
                    ->execute([$user, ...$values]);
                return (int) $db->lastInsertId();
            });
        } catch (PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) !== 1062) throw $error;
            throw new DomainException('Aynı adlı ve aynı baskıdaki kaynak kitaplıkta veya arşivde zaten var.');
        }
    }

    public function update(int $user, int $id, string $action, string $amount): void
    {
        StudyWrite::run($user, 'library_update', null, function (PDO $db) use ($user,$id,$action,$amount) {
            $item = $this->find($user,$id);
            if (!$item) throw new DomainException('Kaynak bulunamadı.');
            if ($action === 'progress' && !$item['archived']) {
                if (!ctype_digit($amount) || (int) $amount > ($item['total_units'] ?? 999999)) {
                    throw new DomainException('Tamamlanan miktar sıfır ile toplam arasında olmalı.');
                }
                $db->prepare('UPDATE learning_resources SET completed_units=? WHERE user_id=? AND id=?')
                    ->execute([(int) $amount,$user,$id]);
            } elseif ($action === 'archive' || $action === 'restore') {
                $db->prepare('UPDATE learning_resources SET archived=? WHERE user_id=? AND id=?')
                    ->execute([(int) ($action === 'archive'),$user,$id]);
            } elseif ($action === 'delete' && $item['archived']) {
                $db->prepare("UPDATE study_records SET resource=COALESCE(NULLIF(resource,''),?),resource_id=NULL,revision=revision+1
                    WHERE user_id=? AND resource_id=?")->execute([$item['name'],$user,$id]);
                $db->prepare('DELETE FROM learning_resources WHERE user_id=? AND id=? AND archived=1')
                    ->execute([$user,$id]);
            } else {
                throw new DomainException('Bu işlem kullanılamıyor.');
            }
            return $id;
        });
    }
}
