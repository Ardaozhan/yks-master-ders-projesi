<?php

declare(strict_types=1);

namespace App\Core;

final class Validator
{
    /** Validate editable profile fields and an optional new password. */
    public function profile(array $input, string $password = ''): array
    {
        $errors = $this->register($input + [
            'email' => 'profile@test.local', 'password' => $password === '' ? '12345678' : $password,
        ]);
        unset($errors['email']);
        return $errors;
    }

    /** Validate registration fields. */
    public function register(array $input): array
    {
        $errors = [];
        $name = trim((string) ($input['full_name'] ?? ''));
        $length = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : preg_match_all('/./us', $name);
        if ($length < 2 || $length > 100) {
            $errors['full_name'] = 'Ad soyad 2-100 karakter olmalıdır.';
        }
        if (!filter_var($input['email'] ?? '', FILTER_VALIDATE_EMAIL) || strlen((string) ($input['email'] ?? '')) > 254) {
            $errors['email'] = 'Geçerli bir e-posta girin.';
        }
        $errors += $this->password((string) ($input['password'] ?? ''));
        if (!in_array($input['student_type'] ?? '', ['grade12', 'graduate'], true)) {
            $errors['student_type'] = 'Öğrenci durumunu seçin.';
        }
        return $errors;
    }

    /** Validate password length for all account creation paths. */
    public function password(string $password): array
    {
        $errors = [];
        $passwordLength = function_exists('mb_strlen') ? mb_strlen($password, 'UTF-8') : preg_match_all('/./us', $password);
        if (str_contains($password,"\0") || !mb_check_encoding($password,'UTF-8')) {
            $errors['password'] = 'Parola geçersiz karakter içeriyor.';
        } elseif ($passwordLength < 8) {
            $errors['password'] = 'Parola en az 8 karakter olmalıdır.';
        } elseif (strlen($password) > 72) {
            $errors['password'] = 'Parola en fazla 72 bayt olmalıdır.';
        }
        return $errors;
    }
}
