<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Core\Like;

final class TopicRepository
{
    public function recent(int $user): array
    {
        $q = Database::connection()->prepare('SELECT r.topic_id FROM study_records r
            JOIN topics t ON t.id=r.topic_id AND t.is_active=1
            JOIN subjects s ON s.id=t.subject_id AND s.is_active=1
            WHERE r.user_id=? GROUP BY r.topic_id ORDER BY MAX(r.studied_on) DESC,MAX(r.id) DESC LIMIT 3');
        $q->execute([$user]);
        return $q->fetchAll(\PDO::FETCH_COLUMN);
    }

    public function labels(): array
    {
        $options = [];
        foreach (['TYT','AYT'] as $exam) {
            foreach ($this->catalog($exam) as $row) {
                $options[$row['id']] = $exam . ' · ' . $row['subject'] . ' · ' . $row['name'];
            }
        }
        return $options;
    }

    public function catalog(string $type): array
    {
        $q = Database::connection()->prepare('SELECT t.id,t.name,t.subject_id,s.name subject FROM topics t
            JOIN subjects s ON s.id=t.subject_id WHERE t.is_active=1 AND s.is_active=1 AND s.exam_type=?
            ORDER BY s.sort_order,s.id,t.sort_order,t.id');
        $q->execute([$type]);
        return $q->fetchAll();
    }

    /** Find active topics belonging to a subject. */
    public function forSubject(int $id, string $query = ''): array
    {
        $sql = 'SELECT t.id, t.subject_id, t.name, t.sort_order FROM topics t '
            . 'JOIN subjects s ON s.id=t.subject_id WHERE t.subject_id=? '
            . 'AND t.is_active=1 AND s.is_active=1 AND (t.name LIKE ? OR s.name LIKE ?) ORDER BY t.sort_order,t.id';
        $stmt = Database::connection()->prepare($sql);
        $pattern = '%' . Like::escape($query) . '%';
        $stmt->execute([$id, $pattern, $pattern]);
        return $stmt->fetchAll();
    }
}
