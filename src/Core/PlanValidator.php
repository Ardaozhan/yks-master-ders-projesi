<?php

declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;
use App\Repositories\PlanRepository;

final class PlanValidator
{
    /** Validate plan fields. */
    public function plan(array $data): array
    {
        $errors = $this->note($data);
        $date = (string) ($data['date'] ?? '');
        $parsed = preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $date) ? DateTimeImmutable::createFromFormat('!Y-m-d', $date) : false;
        if (!$parsed || $parsed->format('Y-m-d') !== $date || $date < '1000-01-01' || $date > '9999-12-31') {
            $errors['date'] = 'Geçerli bir tarih seçin.';
        }
        if (!$this->inRange($data['target_minutes'] ?? '', 5, 600)) {
            $errors['target_minutes'] = 'Hedef süre 5 ile 600 dakika arasında olmalıdır.';
        }
        return $errors;
    }

    public function prepare(array &$data, ?array $plan): array
    {
        $errors = $this->plan($data);
        if (isset($data['request_key']) && (!is_string($data['request_key']) || !preg_match('/^[a-f0-9]{32}$/D', $data['request_key']))) {
            $errors['request_key'] = 'İşlem kodu geçersiz. Sayfayı yenileyin.';
        }
        if ($plan && (int) $plan['target_minutes'] < 5 && (string) $data['target_minutes'] === (string) $plan['target_minutes']) {
            unset($errors['target_minutes']);
        }
        if (($data['type'] ?? '') === 'free') {
            $data['title'] = is_string($data['title'] ?? null) ? trim($data['title']) : '';
            if ($data['title'] === '' || mb_strlen($data['title']) > 150) {
                $errors['title'] = '1 ile 150 karakter arasında bir çalışma adı girin.';
            }
            $data['topic_id'] = null;
            return $errors;
        }
        $data['title'] = null;
        foreach (['subject_id', 'topic_id'] as $name) {
            $v = $data[$name] ?? '';
            $data[$name] = is_string($v) || is_int($v)
                ? filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        }
        $same = $plan && $data['topic_id'] === (int) $plan['topic_id']
            && $data['subject_id'] === (int) $plan['subject_id'] && $plan['exam_type'] === $data['type'];
        if (!$data['topic_id'] || !$data['subject_id'] || (!$same && !(new PlanRepository())->activeTopic(
            $data['topic_id'], $data['subject_id'], (string) $data['type']
        ))) {
            $errors['topic_id'] = 'Geçerli bir ders ve konu seçin.';
        }
        return $errors;
    }

    /** Validate a status change and its record fields. */
    public function status(array $data): array
    {
        $errors = $this->note($data);
        $status = $data['status'] ?? '';
        $actual = $data['actual_minutes'] ?? '';
        if (!in_array($status, ['planned', 'in_progress', 'completed'], true)) {
            $errors['status'] = 'Geçerli bir durum seçin.';
        }
        if ($status !== 'planned' && ($actual !== '' || $status === 'completed') && !$this->inRange($actual, 1, 600)) {
            $errors['actual_minutes'] = 'Gerçekleşen süre 1 ile 600 dakika arasında olmalıdır.';
        }
        return $errors;
    }

    private function note(array $data): array
    {
        $note = (string) ($data['note'] ?? '');
        $length = function_exists('mb_strlen') ? mb_strlen($note, 'UTF-8') : preg_match_all('/./us', $note);
        return $length > 255 ? ['note' => 'Not en fazla 255 karakter olmalıdır.'] : [];
    }

    private function inRange(mixed $value, int $min, int $max): bool
    {
        if (!is_int($value) && !is_string($value)) {
            return false;
        }
        return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]])
            !== false;
    }
}
