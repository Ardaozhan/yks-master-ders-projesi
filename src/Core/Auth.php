<?php

declare(strict_types=1);

namespace App\Core;

final class Auth
{
    /** Return the signed-in user. */
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    /** Check the signed-in user's role. */
    public static function hasRole(string $role): bool
    {
        return (self::user()['role'] ?? null) === $role;
    }

    public static function home(): string
    {
        return match (self::user()['role'] ?? null) {
            'admin' => '/yonetim',
            'advisor' => '/kurum/panel',
            default => '/bugun',
        };
    }

    public static function activeAdvisor(int $id): bool
    {
        $q = Database::connection()->prepare('SELECT 1 FROM advisors WHERE user_id=? AND active=1');
        $q->execute([$id]);
        return (bool)$q->fetchColumn();
    }

    /** Hash a password. */
    public static function hash(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    /** Verify a password against its hash. */
    public static function verify(string $password, string $hash): bool
    {
        return !str_contains($password,"\0") && strlen($password)<=72 && password_verify($password, $hash);
    }

    /** Start an authenticated session. */
    public static function login(array $user): void
    {
        header('Cache-Control: no-store');
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $user['id'], 'full_name' => $user['full_name'], 'role' => $user['role'], 'auth_version'=>(int)$user['auth_version']];
        unset($_SESSION['attempts'], $_SESSION['locked_until'], $_SESSION['_csrf']);
    }

    /** Expire other devices after password changes, recovery or account removal. */
    public static function refresh(): void
    {
        $user = self::user();
        if (!$user) return;
        $q = Database::connection()->prepare('SELECT full_name FROM users WHERE id=? AND role=? AND auth_version=?');
        $q->execute([$user['id'],$user['role'],$user['auth_version'] ?? 1]);
        $name = $q->fetchColumn();
        if ($name===false || ($user['role']==='advisor' && !self::activeAdvisor((int)$user['id']))) {
            self::logout();
            return;
        }
        $_SESSION['user']['auth_version'] ??= 1;
        $_SESSION['user']['full_name'] = $name;
    }

    /** End the authenticated session. */
    public static function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }
}
