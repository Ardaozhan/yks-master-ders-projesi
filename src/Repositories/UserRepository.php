<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class UserRepository
{
    /** Find a user by their id. */
    public function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM users WHERE id=?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Update a student's profile and optional password. */
    public function updateProfile(int $id, array $data, ?string $hash, int $version): bool
    {
        $sql = 'UPDATE users SET full_name=?, student_type=?, updated_at=CURRENT_TIMESTAMP';
        $params = [$data['full_name'], $data['student_type']];
        if ($hash !== null) {
            $sql .= ', password_hash=?,auth_version=auth_version+1,recovery_hash=NULL,recovery_expires=NULL';
            $params[] = $hash;
        }
        $params[] = $id;
        $params[] = $version;
        $q = Database::connection()->prepare($sql . ' WHERE id=? AND auth_version=?');
        $q->execute($params);
        return $hash===null || $q->rowCount()>0;
    }

    /** Find a user by email. */
    public function findByEmail(string $email): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    /** Create a student account. */
    public function create(array $user): void
    {
        $sql = 'INSERT INTO users (full_name,email,password_hash,role,student_type) '
            . "VALUES (?, ?, ?, 'student', ?)";
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([$user['full_name'], $user['email'], $user['password_hash'], $user['student_type']]);
    }
}
