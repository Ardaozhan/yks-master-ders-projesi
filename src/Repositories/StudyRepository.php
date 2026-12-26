<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\{Database, Like, StudyWrite};
use DomainException;
use PDO;

final class StudyRepository
{
    public function between(int $user, string $start, string $end, array $filters = [], ?int $page = null): array
    {
        $sql = "SELECT r.*, COALESCE(t.name,r.title,r.video_title) AS topic_name, COALESCE(s.name,'Serbest çalışma') AS subject_name,
            s.exam_type, l.name library_name, l.edition library_edition FROM study_records r
            LEFT JOIN learning_resources l ON l.id=r.resource_id AND l.user_id=r.user_id
            LEFT JOIN topics t ON r.topic_id=t.id
            LEFT JOIN subjects s ON t.subject_id=s.id WHERE r.user_id=? AND r.studied_on BETWEEN ? AND ?";
        $params = [$user, $start, $end];
        foreach (['ders'=>'s.id', 'konu'=>'r.topic_id', 'kaynak'=>'r.resource_id'] as $k => $column) {
            if (!empty($filters[$k])) {
                $sql .= " AND $column=?";
                $params[] = (int) $filters[$k];
            }
        }
        if (!empty($filters['serbest'])) $sql .= ' AND r.topic_id IS NULL';
        if (!empty($filters['tur'])) {
            $sql .= ' AND r.entry_kind=?';
            $params[] = $filters['tur'];
        }
        if (isset($filters['sonuc'])) {
            $sql .= $filters['sonuc'] === 'detayli' ? ' AND r.correct_answers IS NOT NULL' : ' AND r.correct_answers IS NULL';
        }
        if (isset($filters['q'])) {
            $pattern = '%'.Like::escape($filters['q']).'%';
            $matches = [];
            foreach (['r.video_title','r.teacher','r.title','t.name','r.resource','l.name'] as $field) {
                $matches[] = $field.' LIKE ?';
                $params[] = $pattern;
            }
            $sql .= ' AND ('.implode(' OR ', $matches).')';
        }
        $sql .= ' ORDER BY r.studied_on DESC, r.id DESC';
        if ($page !== null) {
            $sql .= ' LIMIT 21 OFFSET ' . (max(0, $page - 1) * 20);
        }
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function add(int $user, array $data, string $key): int
    {
        return StudyWrite::run($user, 'session', $key, function (PDO $db) use ($user, $data) {
            $plan = null;
            if (!empty($data['plan_id'])) {
                $plan = (new PlanRepository())->findForUser((int) $data['plan_id'], $user);
                if (!$plan) {
                    throw new DomainException('Plan bulunamadı.');
                }
            }
            $stmt = $db->prepare('INSERT INTO study_records (user_id,plan_id,topic_id,title,actual_minutes,studied_on,note)
                VALUES (?,?,?,?,?,?,?)');
            $stmt->execute([$user, $plan['id'] ?? null, $plan['topic_id'] ?? null, $plan ? $plan['title'] : $data['title'],
                $data['actual_minutes'], $data['date'], $data['note']]);
            $id = (int) $db->lastInsertId();
            if ($plan) {
                $state = !empty($data['finished']) || $plan['status'] === 'completed' ? 'completed' : 'in_progress';
                $db->prepare('UPDATE study_plans SET status=? WHERE id=? AND user_id=?')
                    ->execute([$state, $plan['id'], $user]);
            }
            return $id;
        });
    }

    public function record(int $user, int $id): ?array
    {
        $stmt = Database::connection()->prepare("SELECT * FROM study_records WHERE user_id=? AND id=? AND entry_kind='time'");
        $stmt->execute([$user, $id]);
        return $stmt->fetch() ?: null;
    }

    public function revise(int $user, int $id, ?array $data): void
    {
        StudyWrite::run($user, 'revise', null, function (PDO $db) use ($user, $id, $data) {
            $record = $this->record($user, $id);
            if (!$record) {
                throw new DomainException('Kayıt bulunamadı.');
            }
            if ($data === null) {
                $db->prepare('DELETE FROM study_records WHERE id=? AND user_id=?')->execute([$id, $user]);
            } else {
                $db->prepare('UPDATE study_records SET studied_on=?, actual_minutes=?, note=? WHERE id=? AND user_id=?')
                    ->execute([$data['date'], $data['actual_minutes'], $data['note'], $id, $user]);
            }
            if ($record['plan_id']) {
                $db->prepare("UPDATE study_plans SET status='planned' WHERE id=? AND user_id=?
                    AND NOT EXISTS (SELECT 1 FROM study_records WHERE plan_id=? AND actual_minutes>0)")
                    ->execute([$record['plan_id'], $user, $record['plan_id']]);
            }
            return $id;
        });
    }

    public function preferences(int $user): ?array
    {
        $q = Database::connection()->prepare('SELECT * FROM study_preferences WHERE user_id=?');
        $q->execute([$user]);
        $row = $q->fetch();
        if (!$row) {
            return null;
        }
        foreach (['days','subjects'] as $k) {
            $row[$k] = $row[$k] === '' ? [] : array_map('intval', explode(',', $row[$k]));
        }
        return $row;
    }

    public function configure(int $user, array $subjects, array $days, ?int $minutes): void
    {
        $q = Database::connection()->prepare('INSERT INTO study_preferences(user_id,subjects,days,minutes) VALUES (?,?,?,?)
            ON DUPLICATE KEY UPDATE subjects=VALUES(subjects),days=VALUES(days),minutes=VALUES(minutes)');
        $q->execute([$user, implode(',', $subjects), implode(',', $days), $minutes]);
    }
}
