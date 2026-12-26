<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\{Database, StudyWrite};
use DomainException;
use PDO;

final class MistakeRepository
{
    private const FIELDS = 'SELECT m.*, EXISTS(SELECT 1 FROM mistake_images i WHERE i.mistake_id=m.id) has_image,
        (SELECT COUNT(*) FROM mistake_attempts a WHERE a.mistake_id=m.id) attempts FROM mistakes m WHERE m.user_id=?';
    private const STALE = 'Kayıt değişti. Son halini açıp tekrar dene.';

    public function find(int $user, int $id): ?array
    {
        $db = Database::connection();
        $q = $db->prepare(self::FIELDS.' AND m.id=?');
        $q->execute([$user,$id]);
        $row = $q->fetch();
        if (!$row) return null;
        $q = $db->prepare('SELECT * FROM mistake_attempts WHERE mistake_id=? ORDER BY id DESC');
        $q->execute([$id]);
        $row['history'] = $q->fetchAll();
        return $row;
    }

    public function photo(int $user, int $id): ?string
    {
        $q = Database::connection()->prepare('SELECT i.jpeg FROM mistake_images i JOIN mistakes m ON m.id=i.mistake_id
            WHERE m.user_id=? AND m.id=?');
        $q->execute([$user,$id]);
        return $q->fetchColumn() ?: null;
    }

    public function sources(int $user): array
    {
        $q = Database::connection()->prepare('SELECT e.id exam_id,e.name,e.taken_on,s.section_code,s.section_label
            FROM practice_exams e JOIN practice_exam_sections s ON e.id=s.exam_id
            WHERE e.user_id=? ORDER BY e.taken_on DESC,e.id DESC,s.sort_order');
        $q->execute([$user]);
        $options = [];
        foreach ($q as $row) {
            $row['source_label'] = date('d.m.Y',strtotime($row['taken_on'])).' · '.$row['name'].' · '.$row['section_label'];
            $options[$row['exam_id'].':'.$row['section_code']] = $row;
        }
        return $options;
    }

    /** Group manually named topics per student, separate from the official catalogue. */
    public function ownTopics(int $user): array
    {
        $q = Database::connection()->prepare('SELECT MIN(id) id,topic_label FROM mistakes
            WHERE user_id=? AND topic_id IS NULL GROUP BY topic_label ORDER BY topic_label');
        $q->execute([$user]);
        $choices = [];
        foreach ($q as $row) $choices['own-'.$row['id']] = $row['topic_label'];
        return $choices;
    }

    public function counts(int $user): array
    {
        $q = Database::connection()->prepare("SELECT COUNT(*) total, COALESCE(SUM(review_on<=?),0) due,
            COALESCE(SUM(last_result='right'),0) solved FROM mistakes WHERE user_id=?");
        $q->execute([date('Y-m-d'),$user]);
        return array_map('intval',$q->fetch());
    }

    public function listing(int $user, string $filter, string $reason, int $topic, int $exam, int $page, ?string $custom = null): array
    {
        $sql = self::FIELDS;
        $args = [$user];
        if ($filter==='due') {
            $sql .= ' AND m.review_on<=?';
            $args[] = date('Y-m-d');
        } elseif ($filter==='open') {
            $sql .= " AND (m.last_result IS NULL OR m.last_result<>'right')";
        } elseif ($filter==='solved') {
            $sql .= " AND m.last_result='right'";
        }
        if ($custom!==null) {
            $sql .= ' AND m.topic_id IS NULL AND m.topic_label=?';
            $args[] = $custom;
        }
        foreach (['reason'=>$reason,'topic_id'=>$topic,'exam_id'=>$exam] as $field=>$value) {
            if (!$value) continue;
            $sql .= ' AND m.'.$field.'=?';
            $args[] = $value;
        }
        $sql .= ' ORDER BY m.review_on IS NULL,m.review_on,m.id DESC LIMIT 13 OFFSET '.(max(0,$page-1)*12);
        $q = Database::connection()->prepare($sql);
        $q->execute($args);
        return $q->fetchAll();
    }

    public function save(int $user, ?int $id, int $revision, array $data, ?string $photo, bool $remove, string $key): int
    {
        return StudyWrite::run($user,$id ? 'mistake_edit' : 'mistake_add',$key,
            static function (PDO $db) use ($user,$id,$revision,$data,$photo,$remove) {
                if ($data['exam_id'] !== null) {
                    $q = $db->prepare('SELECT 1 FROM practice_exams e JOIN practice_exam_sections s ON e.id=s.exam_id
                        WHERE e.user_id=? AND e.id=? AND s.section_code=?');
                    $q->execute([$user,$data['exam_id'],$data['section_code']]);
                    if (!$q->fetchColumn()) throw new DomainException('Deneme artık mevcut değil.');
                }
                $values = [$data['topic_id'],$data['topic_label'],$data['exam_id'],$data['section_code'],$data['source_label'],
                    $data['question'],$data['original_result'],$data['reason'],$data['note'],$data['review_on']];
                if ($id === null) {
                    $db->prepare('INSERT INTO mistakes (topic_id,topic_label,exam_id,section_code,source_label,question,
                        original_result,reason,note,review_on,user_id) VALUES (?,?,?,?,?,?,?,?,?,?,?)')->execute([...$values,$user]);
                    $id = (int)$db->lastInsertId();
                } else {
                    $q = $db->prepare('UPDATE mistakes SET topic_id=?,topic_label=?,exam_id=?,section_code=?,source_label=?,
                        question=?,original_result=?,reason=?,note=?,review_on=?,revision=revision+1 WHERE user_id=? AND id=? AND revision=?');
                    $q->execute([...$values,$user,$id,$revision]);
                    if (!$q->rowCount()) throw new DomainException(self::STALE);
                }
                if ($remove || $photo!==null) $db->prepare('DELETE FROM mistake_images WHERE mistake_id=?')->execute([$id]);
                if ($photo!==null) {
                    $q = $db->prepare('INSERT INTO mistake_images (mistake_id,jpeg) VALUES (?,?)');
                    $q->bindValue(1,$id,PDO::PARAM_INT);
                    $q->bindValue(2,$photo,PDO::PARAM_LOB);
                    $q->execute();
                }
                return $id;
            });
    }

    public function attempt(int $user, int $id, int $revision, array $data, string $key): int
    {
        return StudyWrite::run($user,'mistake_attempt',$key,static function (PDO $db) use ($user,$id,$revision,$data) {
            $q = $db->prepare('INSERT INTO mistake_attempts (mistake_id,result,note,scheduled_for,next_review)
                SELECT id,?,?,review_on,? FROM mistakes WHERE user_id=? AND id=? AND revision=?');
            $q->execute([$data['result'],$data['note'],$data['review_on'],$user,$id,$revision]);
            if (!$q->rowCount()) throw new DomainException(self::STALE);
            $db->prepare('UPDATE mistakes SET last_result=?,review_on=?,revision=revision+1 WHERE user_id=? AND id=?')
                ->execute([$data['result'],$data['review_on'],$user,$id]);
            return $id;
        });
    }

    public function delete(int $user, int $id, int $revision): void
    {
        StudyWrite::run($user,'mistake_delete',null,static function (PDO $db) use ($user,$id,$revision) {
            $q = $db->prepare('DELETE FROM mistakes WHERE user_id=? AND id=? AND revision=?');
            $q->execute([$user,$id,$revision]);
            if (!$q->rowCount()) throw new DomainException(self::STALE);
            return $id;
        });
    }
}
