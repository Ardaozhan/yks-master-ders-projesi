<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class ProgressRepository
{
    /** List active topics and the student's progress. */
    public function forSubject(int $userId, int $subjectId): array
    {
        $sql = "SELECT t.*, COALESCE(p.status, 'not_started') AS status FROM topics t "
            . 'JOIN subjects s ON s.id=t.subject_id LEFT JOIN student_topic_progress p '
            . 'ON p.topic_id=t.id AND p.user_id=? WHERE s.id=? AND s.is_active=1 AND t.is_active=1 '
            . 'ORDER BY t.sort_order,t.id';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([$userId, $subjectId]);
        return $stmt->fetchAll();
    }

    /** Save the student's status for an active topic. */
    public function set(int $userId, int $topicId, string $status): void
    {
        $sql = 'INSERT INTO student_topic_progress (user_id,topic_id,status) '
            . 'SELECT ?,t.id,? FROM topics t JOIN subjects s ON s.id=t.subject_id '
            . 'WHERE t.id=? AND t.is_active=1 AND s.is_active=1 '
            . 'ON DUPLICATE KEY UPDATE status=VALUES(status), updated_at=NOW()';
        Database::connection()->prepare($sql)->execute([$userId, $status, $topicId]);
    }
}
