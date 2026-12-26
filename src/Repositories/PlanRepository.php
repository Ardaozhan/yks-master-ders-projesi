<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\StudyWrite;
use DomainException;
use PDO;

final class PlanRepository
{
    /** Summarize plans already filtered by owner and date. */
    public static function dailyTotals(array $plans): array
    {
        $totals = ['plans' => 0, 'completed' => 0, 'target' => 0, 'actual' => 0];
        foreach ($plans as $plan) {
            $totals['plans']++;
            $totals['completed'] += (int) ($plan['status'] === 'completed');
            $totals['target'] += (int) $plan['target_minutes'];
            $totals['actual'] += (int) ($plan['actual_minutes'] ?? 0);
        }
        return $totals;
    }

    /** Find plans owned by a student within a date range. */
    public function forRange(int $userId, string $start, string $end): array
    {
        $stmt = Database::connection()->prepare($this->select()
            . ' WHERE p.user_id = ? AND p.plan_date BETWEEN ? AND ? ORDER BY p.plan_date, p.id');
        $stmt->execute([$userId, $start, $end]);
        return $stmt->fetchAll();
    }
    /** Find plans owned by a student for a date. */
    public function forDate(int $userId, string $date): array
    {
        $sql = $this->select() . ' WHERE p.user_id = ? AND p.plan_date = ? ORDER BY p.id';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([$userId, $date]);
        return $stmt->fetchAll();
    }

    /** Find one plan only when owned by the student. */
    public function findForUser(int $id, int $userId): ?array
    {
        $stmt = Database::connection()->prepare($this->select() . ' WHERE p.id = ? AND p.user_id = ?');
        $stmt->execute([$id, $userId]);
        return $stmt->fetch() ?: null;
    }

    /** Check whether an active topic belongs to an active subject and exam type. */
    public function activeTopic(int $topicId, int $subjectId, string $type): bool
    {
        $sql = 'SELECT t.id FROM topics t JOIN subjects s ON s.id = t.subject_id '
            . 'WHERE t.id = ? AND s.id = ? AND s.exam_type = ? AND t.is_active = 1 AND s.is_active = 1';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([$topicId, $subjectId, $type]);
        return (bool) $stmt->fetch();
    }

    public function create(int $userId, array $data): int
    {
        return StudyWrite::run($userId, 'plan', $data['request_key'] ?? null,
            fn (PDO $db) => $this->insert($db, $userId, $data));
    }

    private function insert(PDO $db, int $user, array $data): int
    {
        $db->prepare('INSERT INTO study_plans (user_id,topic_id,title,plan_date,target_minutes,note) VALUES (?,?,?,?,?,?)')
            ->execute([$user, $data['topic_id'], $data['title'] ?? null, $data['date'], $data['target_minutes'], $data['note']]);
        return (int) $db->lastInsertId();
    }

    public function update(int $id, int $userId, array $data): int
    {
        return StudyWrite::run($userId, 'update', null, function (PDO $db) use ($id, $userId, $data) {
            if (!$this->findForUser($id, $userId)) {
                return 0;
            }
            $db->prepare('UPDATE study_plans SET topic_id=?,title=?,plan_date=?,target_minutes=?,note=? WHERE id=? AND user_id=?')
                ->execute([$data['topic_id'], $data['title'] ?? null, $data['date'], $data['target_minutes'], $data['note'], $id, $userId]);
            return 1;
        });
    }

    /** Legacy PATCH replaces one duration. Never flatten multiple distinct sessions. */
    public function changeStatus(int $id, int $userId, array $data): int
    {
        return StudyWrite::run($userId, 'status', null, function (PDO $db) use ($id, $userId, $data) {
            $plan = $this->findForUser($id, $userId);
            if (!$plan) {
                return 0;
            }
            $db->prepare('UPDATE study_plans SET status=? WHERE id=? AND user_id=?')
                ->execute([$data['status'], $id, $userId]);
            if ($data['status'] === 'planned' || ($data['actual_minutes'] === '' && $data['note'] === '')) {
                return 1;
            }
            $minutes = $data['actual_minutes'] === '' ? $plan['actual_minutes'] : (int) $data['actual_minutes'];
            if ((int) $plan['sessions'] > 1) {
                if ((int) $minutes !== (int) $plan['actual_minutes'] || ($plan['record_note'] ?? '') !== $data['note']) {
                    throw new DomainException('Birden çok çalışma var. Her kaydı kendi gününden düzenleyin.');
                }
            } elseif ($plan['sessions']) {
                $db->prepare('UPDATE study_records SET actual_minutes=?,note=? WHERE plan_id=? AND user_id=?')
                    ->execute([$minutes, $data['note'], $id, $userId]);
            } else {
                $db->prepare('INSERT INTO study_records (user_id,plan_id,topic_id,title,actual_minutes,studied_on,note)
                    VALUES (?,?,?,?,?,?,?)')->execute([$userId, $id, $plan['topic_id'], $plan['title'], $minutes,
                        $plan['plan_date'], $data['note']]);
            }
            return 1;
        });
    }

    public function carry(int $id, int $user, string $from, string $to, string $key): int
    {
        return StudyWrite::run($user, 'carry', $key, function (PDO $db) use ($id, $user, $from, $to) {
            $plan = $this->findForUser($id, $user);
            if (!$plan || $plan['plan_date'] !== $from || $to <= $from || $plan['status'] === 'completed') {
                throw new DomainException('Plan değişti. Günü yenileyip yeniden deneyin.');
            }
            $spent = (int) $plan['actual_minutes'];
            $remaining = (int) $plan['target_minutes'] - $spent;
            if ($remaining <= 0) {
                throw new DomainException('Taşınacak süre kalmadı.');
            }
            if (!$spent) {
                $db->prepare('UPDATE study_plans SET plan_date=? WHERE id=? AND user_id=?')->execute([$to, $id, $user]);
                return $id;
            }
            $db->prepare("UPDATE study_plans SET target_minutes=?,status='completed' WHERE id=? AND user_id=?")
                ->execute([$spent, $id, $user]);
            return $this->insert($db, $user, ['topic_id'=>$plan['topic_id'], 'title'=>$plan['title'],
                'date'=>$to, 'target_minutes'=>$remaining, 'note'=>$plan['note']]);
        });
    }

    /** The foreign key detaches sessions while retaining their own student, topic and date. */
    public function delete(int $id, int $userId): int
    {
        return StudyWrite::run($userId, 'delete', null, function (PDO $db) use ($id, $userId) {
            $q = $db->prepare('DELETE FROM study_plans WHERE id=? AND user_id=?');
            $q->execute([$id, $userId]);
            return $q->rowCount();
        });
    }

    private function select(): string
    {
        return "SELECT p.*, COALESCE(t.name,p.title) AS topic_name, COALESCE(s.name,'Serbest çalışma') AS subject_name,
            s.exam_type, s.id AS subject_id,
            (SELECT SUM(r.actual_minutes) FROM study_records r WHERE r.plan_id=p.id AND r.user_id=p.user_id) actual_minutes,
            (SELECT COUNT(*) FROM study_records r WHERE r.plan_id=p.id AND r.user_id=p.user_id) sessions,
            (SELECT r.note FROM study_records r WHERE r.plan_id=p.id AND r.user_id=p.user_id
                ORDER BY r.studied_on DESC,r.id DESC LIMIT 1) record_note
            FROM study_plans p LEFT JOIN topics t ON t.id=p.topic_id LEFT JOIN subjects s ON s.id=t.subject_id";
    }
}
