<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class LoginAttemptRepository
{
    public function recordFailure(string $email, string $ip): void
    {
        $this->cleanup();
        Database::connection()->prepare('INSERT INTO login_attempts (email,ip_address,attempted_at) VALUES (?,?,NOW())')
            ->execute([$email, $ip]);
    }

    public function recentFailures(string $email, string $ip, int $windowSeconds): int
    {
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM login_attempts WHERE email=? AND ip_address=? '
            . 'AND attempted_at >= DATE_SUB(NOW(), INTERVAL ? SECOND)');
        $stmt->execute([$email, $ip, $windowSeconds]);
        return (int) $stmt->fetchColumn();
    }

    public function recentFailuresForEmail(string $email, int $windowSeconds): int
    {
        $stmt = Database::connection()->prepare('SELECT COUNT(*) FROM login_attempts WHERE email=? '
            . 'AND attempted_at >= DATE_SUB(NOW(), INTERVAL ? SECOND)');
        $stmt->execute([$email, $windowSeconds]);
        return (int) $stmt->fetchColumn();
    }

    public function recentFailuresForIp(string $ip, int $windowSeconds): int
    {
        $stmt = Database::connection()->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip_address=? "
            . "AND attempted_at >= DATE_SUB(NOW(), INTERVAL ? SECOND) AND email NOT LIKE 'register:%' "
            . "AND email NOT LIKE 'profile:%'");
        $stmt->execute([$ip, $windowSeconds]);
        return (int) $stmt->fetchColumn();
    }

    public function recentRegistrationsForIp(string $ip, int $windowSeconds): int
    {
        $stmt = Database::connection()->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip_address=? "
            . "AND attempted_at >= DATE_SUB(NOW(), INTERVAL ? SECOND) AND email LIKE 'register:%'");
        $stmt->execute([$ip, $windowSeconds]);
        return (int) $stmt->fetchColumn();
    }

    public function clear(string $email, string $ip): void
    {
        Database::connection()->prepare('DELETE FROM login_attempts WHERE email=? AND ip_address=?')->execute([$email, $ip]);
    }

    public function cleanup(): void
    {
        Database::connection()->prepare('DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 1 DAY)')
            ->execute();
    }
}
