<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class SummaryRepository
{
    /** Aggregate one student's plans and actual minutes within a date range. */
    public function totals(int $userId, string $start, string $end): array
    {
        $sql = "SELECT COUNT(*) AS plans, SUM(p.status='completed') AS completed, "
            . 'COALESCE(SUM(p.target_minutes),0) AS target, COALESCE(SUM(r.actual_minutes),0) AS actual '
            . 'FROM study_plans p LEFT JOIN study_records r ON r.plan_id=p.id '
            . 'WHERE p.user_id=? AND p.plan_date BETWEEN ? AND ?';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([$userId, $start, $end]);
        return $stmt->fetch();
    }

    /** Aggregate a student's plans by subject. */
    public function bySubject(int $userId, string $start, string $end): array
    {
        $sql = "SELECT s.name, s.exam_type, COUNT(*) AS plans, SUM(p.status='completed') AS completed, "
            . 'COALESCE(SUM(r.actual_minutes),0) AS actual FROM study_plans p '
            . 'JOIN topics t ON t.id=p.topic_id JOIN subjects s ON s.id=t.subject_id '
            . 'LEFT JOIN study_records r ON r.plan_id=p.id WHERE p.user_id=? AND p.plan_date BETWEEN ? AND ? '
            . 'GROUP BY s.id,s.name,s.exam_type ORDER BY s.name,s.exam_type';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([$userId, $start, $end]);
        return $stmt->fetchAll();
    }

    /** List completed plans belonging to a student. */
    public function completed(int $userId, string $start, string $end): array
    {
        $sql = "SELECT s.name AS subject,s.exam_type,t.name AS topic FROM study_plans p JOIN topics t ON t.id=p.topic_id "
            . "JOIN subjects s ON s.id=t.subject_id WHERE p.user_id=? AND p.plan_date BETWEEN ? AND ? "
            . "AND p.status='completed' ORDER BY s.name,t.name";
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([$userId, $start, $end]);
        return $stmt->fetchAll();
    }
}
