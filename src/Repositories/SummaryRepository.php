<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class SummaryRepository
{
    /** Keep plan targets on the scheduled date and sessions on the date studied. */
    public function dailyActivity(int $userId, string $start, string $end): array
    {
        $query = Database::connection()->prepare(
            "SELECT activity_day, SUM(target) AS target, SUM(actual) AS actual, SUM(questions) AS questions,
                SUM(exams) AS exams, SUM(videos) AS videos, SUM(lessons) AS lessons, SUM(detailed) AS detailed,
                SUM(correct) AS correct, SUM(wrong) AS wrong, SUM(blanks) AS blanks FROM (
                SELECT plan_date AS activity_day, target_minutes AS target, 0 AS actual,
                    0 questions, 0 videos, 0 lessons, 0 detailed, 0 correct, 0 wrong, 0 blanks, 0 exams
                FROM study_plans WHERE user_id=? AND plan_date BETWEEN ? AND ?
                UNION ALL
                SELECT studied_on, 0, COALESCE(actual_minutes, 0), COALESCE(question_count, 0),
                    entry_kind='video', entry_kind='topic', IF(correct_answers IS NULL,0,question_count),
                    COALESCE(correct_answers,0), COALESCE(wrong_answers,0), COALESCE(blank_answers,0), 0
                FROM study_records WHERE user_id=? AND studied_on BETWEEN ? AND ?
                UNION ALL
                SELECT taken_on, 0, 0, 0, 0, 0, 0, 0, 0, 0, 1
                FROM practice_exams WHERE user_id=? AND taken_on BETWEEN ? AND ?
            ) AS activity GROUP BY activity_day ORDER BY activity_day"
        );
        $query->execute([$userId, $start, $end, $userId, $start, $end, $userId, $start, $end]);
        return array_column($query->fetchAll(), null, 'activity_day');
    }

    /** Aggregate one student's plans and actual minutes within a date range. */
    public function totals(int $userId, string $start, string $end): array
    {
        $sql = "SELECT COUNT(*) AS plans, COALESCE(SUM(p.status='completed'),0) AS completed,
            COALESCE(SUM(p.target_minutes),0) AS target,
            (SELECT COALESCE(SUM(actual_minutes),0) FROM study_records WHERE user_id=? AND studied_on BETWEEN ? AND ?) AS actual
            FROM study_plans p WHERE p.user_id=? AND p.plan_date BETWEEN ? AND ?";
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([$userId, $start, $end, $userId, $start, $end]);
        return $stmt->fetch();
    }

    public function bySubject(int $userId, string $start, string $end): array
    {
        $sql = "SELECT s.id subject_id, COALESCE(s.name,'Serbest çalışma') name, COALESCE(s.exam_type,'Diğer') exam_type,
            SUM(x.plans) plans, SUM(x.completed) completed, SUM(x.actual) actual,
            SUM(x.questions) questions, SUM(x.videos) videos, SUM(x.lessons) lessons FROM (
                SELECT topic_id, 1 plans, status='completed' completed, 0 actual, 0 questions, 0 videos, 0 lessons
                FROM study_plans WHERE user_id=? AND plan_date BETWEEN ? AND ?
                UNION ALL
                SELECT topic_id,0,0,COALESCE(actual_minutes,0),COALESCE(question_count,0),entry_kind='video',entry_kind='topic' FROM study_records
                WHERE user_id=? AND studied_on BETWEEN ? AND ? AND (actual_minutes IS NOT NULL OR entry_kind<>'time')
            ) x LEFT JOIN topics t ON t.id=x.topic_id LEFT JOIN subjects s ON s.id=t.subject_id
            GROUP BY s.id,s.name,s.exam_type ORDER BY name,exam_type";
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([$userId, $start, $end, $userId, $start, $end]);
        return $stmt->fetchAll();
    }

    /** List completed plans belonging to a student. */
    public function completed(int $userId, string $start, string $end): array
    {
        $sql = "SELECT COALESCE(s.name,'Serbest çalışma') AS subject,COALESCE(s.exam_type,'Diğer') exam_type,COALESCE(t.name,p.title) AS topic FROM study_plans p LEFT JOIN topics t ON t.id=p.topic_id "
            . "LEFT JOIN subjects s ON s.id=t.subject_id WHERE p.user_id=? AND p.plan_date BETWEEN ? AND ? "
            . "AND p.status='completed' ORDER BY s.name,t.name";
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([$userId, $start, $end]);
        return $stmt->fetchAll();
    }
}
