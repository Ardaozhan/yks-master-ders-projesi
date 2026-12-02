<?php

declare(strict_types=1);

namespace App\Core;

final class AdminValidator
{
    /** Validate catalog fields. */
    public function validate(array $data, bool $subject): array
    {
        $errors = [];
        $name = trim($data['name'] ?? '');
        $length = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : preg_match_all('/./us', $name);
        if ($length < 2 || $length > 100) {
            $errors['name'] = 'Ad 2-100 karakter olmalıdır.';
        }
        if ($subject && !in_array($data['exam_type'] ?? '', ['TYT', 'AYT'], true)) {
            $errors['exam_type'] = 'Geçerli bir sınav türü seçin.';
        }
        $order = $data['sort_order'] ?? '';
        if (!preg_match('/\A[0-9]+\z/', $order) || (int) $order > 999) {
            $errors['sort_order'] = 'Sıra 0-999 arasında olmalıdır.';
        }
        return $errors;
    }
}
