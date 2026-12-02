<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\{Database, Like};
use PDO;

final class AdminRepository
{
    /** List a page of subjects, including inactive entries. */
    public function subjects(string $type, string $query, int $page): array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM subjects WHERE exam_type=? AND name LIKE ? '
            . 'ORDER BY sort_order,id LIMIT 20 OFFSET ?');
        $stmt->bindValue(1, $type);
        $stmt->bindValue(2, '%' . Like::escape($query) . '%');
        $stmt->bindValue(3, ($page - 1) * 20, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Count matching subjects. */
    public function count(string $type, string $query): int
    {
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM subjects WHERE exam_type=? AND name LIKE ?');
        $stmt->execute([$type, '%' . Like::escape($query) . '%']);
        return (int) $stmt->fetchColumn();
    }

    /** Find a catalog entry by id. */
    public function find(string $type, int $id): ?array
    {
        $table = $type === 'subject' ? 'subjects' : 'topics';
        $stmt = Database::connection()->prepare("SELECT * FROM $table WHERE id=?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** List all topics belonging to a subject. */
    public function topics(int $subjectId): array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM topics WHERE subject_id=? ORDER BY sort_order,id');
        $stmt->execute([$subjectId]);
        return $stmt->fetchAll();
    }

    /** Check whether an entry has a duplicate name in its scope. */
    public function duplicate(string $type, array $data, int $id): bool
    {
        $table = $type === 'subject' ? 'subjects' : 'topics';
        $scope = $type === 'subject' ? 'exam_type' : 'subject_id';
        $stmt = Database::connection()->prepare("SELECT COUNT(*) FROM $table WHERE $scope=? AND name=? AND id<>?");
        $stmt->execute([$data[$scope], $data['name'], $id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Insert or update a catalog entry. */
    public function save(string $type, array $data, int $id): int
    {
        $table = $type === 'subject' ? 'subjects' : 'topics';
        $scope = $type === 'subject' ? 'exam_type' : 'subject_id';
        $sql = $id ? "UPDATE $table SET $scope=?,name=?,sort_order=? WHERE id=?"
            : "INSERT INTO $table ($scope,name,sort_order) VALUES (?,?,?)";
        $params = [$data[$scope], $data['name'], (int) $data['sort_order']];
        if ($id) {
            $params[] = $id;
        }
        Database::connection()->prepare($sql)->execute($params);
        return $id ?: (int) Database::connection()->lastInsertId();
    }

    /** Toggle an existing entry without deleting it. */
    public function toggle(string $type, int $id): bool
    {
        $table = $type === 'subject' ? 'subjects' : 'topics';
        $stmt = Database::connection()->prepare("UPDATE $table SET is_active=1-is_active WHERE id=?");
        $stmt->execute([$id]);
        return $stmt->rowCount() === 1;
    }
}
