<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class HistoryRepository
{
    public function subjects(): array
    {
        return Database::connection()->query('SELECT * FROM subjects ORDER BY exam_type, sort_order, id')->fetchAll();
    }

    public function topics(): array
    {
        return Database::connection()->query('SELECT id, subject_id, name, is_active FROM topics ORDER BY sort_order, id')->fetchAll();
    }

    /** Count a student's matching past plans. */
    public function count(int $userId, array $filters): int
    {
        [$where, $params] = $this->conditions($userId, $filters);
        $stmt = Database::connection()->prepare('SELECT COUNT(*)' . $this->joins() . $where);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** List one page of a student's matching past plans. */
    public function page(int $userId, array $filters, int $page): array
    {
        [$where, $params] = $this->conditions($userId, $filters);
        $sql = $this->select() . $where . ' ORDER BY p.plan_date DESC,p.id DESC LIMIT 20 OFFSET :offset';
        $stmt = Database::connection()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':offset', ($page - 1) * 20, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Find a past plan only if it belongs to the student. */
    public function findForUser(int $id, int $userId): ?array
    {
        $stmt = Database::connection()->prepare($this->select() . ' WHERE p.id=? AND p.user_id=? '
            . 'AND p.plan_date<=?');
        $stmt->execute([$id, $userId, date('Y-m-d')]);
        return $stmt->fetch() ?: null;
    }

    private function conditions(int $userId, array $filters): array
    {
        $where = ' WHERE p.user_id=:user AND p.plan_date<=:today';
        $params = ['user' => $userId, 'today' => date('Y-m-d')];
        foreach (['baslangic' => 'p.plan_date >=', 'bitis' => 'p.plan_date <=',
            'ders' => 's.id =', 'konu' => 't.id ='] as $key => $condition) {
            if (($filters[$key] ?? '') !== '') {
                $where .= " AND $condition :$key";
                $params[$key] = $filters[$key];
            }
        }
        return [$where, $params];
    }

    private function joins(): string
    {
        return ' FROM study_plans p LEFT JOIN topics t ON t.id=p.topic_id LEFT JOIN subjects s ON s.id=t.subject_id '
            . 'LEFT JOIN study_records r ON r.id=(SELECT MAX(sr.id) FROM study_records sr WHERE sr.plan_id=p.id AND sr.user_id=p.user_id)';
    }

    private function select(): string
    {
        return 'SELECT p.*, COALESCE(t.name,p.title) AS topic_name, COALESCE(s.name,\'Serbest çalışma\') AS subject_name, COALESCE(s.exam_type,\'Diğer\') AS exam_type, s.id AS subject_id, '
            . '(SELECT SUM(sr.actual_minutes) FROM study_records sr WHERE sr.plan_id=p.id AND sr.user_id=p.user_id) actual_minutes, r.studied_on, r.note AS record_note, r.created_at AS record_created_at, '
            . 'r.updated_at AS record_updated_at' . $this->joins();
    }
}
