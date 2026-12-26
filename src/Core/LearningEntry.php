<?php
declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;

final class LearningEntry
{
    public const LABELS = ['questions'=>'Soru', 'video'=>'Video', 'topic'=>'Konu'];
    public const RESULTS = ['correct_answers'=>'Doğru', 'wrong_answers'=>'Yanlış', 'blank_answers'=>'Boş'];

    public static function validDay(string $day): bool
    {
        return $day >= '1000-01-01' && $day <= date('Y-m-d')
            && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $day)
            && DateTimeImmutable::createFromFormat('!Y-m-d', $day)?->format('Y-m-d') === $day;
    }

    /** The catalogue is supplied by the server, never trusted from the form. */
    public static function validate(array $raw, array $allowedTopics): array
    {
        $errors = [];
        $read = static function (string $key) use ($raw, &$errors): string {
            $value = $raw[$key] ?? '';
            if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
                $errors[$key] = 'Geçersiz değer.';
                return '';
            }
            return trim($value);
        };
        $text = static function (string $key, int $limit) use ($read, &$errors): ?string {
            $value = $read($key);
            if (mb_strlen($value) > $limit) $errors[$key] = "En fazla $limit karakter yazabilirsin.";
            return $value === '' ? null : $value;
        };
        $number = static function (string $key, int $min, int $max) use ($read, &$errors): ?int {
            $value = $read($key);
            if ($value === '') return null;
            if (!ctype_digit($value) || (int) $value < $min || (int) $value > $max) {
                $errors[$key] = "$min ile $max arasında tam sayı gir.";
                return null;
            }
            return (int) $value;
        };
        $kind = $read('entry_kind');
        if (!isset(self::LABELS[$kind])) $errors['entry_kind'] = 'Bir kayıt türü seç.';
        $day = $read('studied_on');
        if (!self::validDay($day)) $errors['studied_on'] = 'Bugün veya geçmiş bir gün seç.';
        $topic = $read('topic_id');
        $title = $text('title', 150);
        if ($topic !== '' && $topic !== 'custom' && !isset($allowedTopics[$topic])) {
            $errors['topic_id'] = 'Listeden bir konu seç.';
        }
        if ($topic === '' || $topic === 'custom') {
            if ($title === null && $kind !== 'video') $errors['title'] = 'Bir konu seç veya kendi konu adını yaz.';
            $topic = null;
        } else {
            $title = null;
        }
        $questions = $kind === 'questions';
        $video = $kind === 'video';
        $data = [
            'entry_kind'=>$kind, 'studied_on'=>$day, 'topic_id'=>$topic, 'title'=>$title,
            'actual_minutes'=>$number('actual_minutes', 1, 600), 'note'=>$text('note', 255),
            'resource'=>$text('resource', 150),
            'question_count'=>$questions ? $number('question_count', 1, 9999) : null,
            'video_title'=>$video ? $text('video_title', 200) : null,
            'video_url'=>$video ? $text('video_url', 1000) : null,
            'teacher'=>$video ? $text('teacher', 100) : null,
        ];
        foreach (self::RESULTS as $field => $label) {
            $data[$field] = $questions ? $number($field, 0, 9999) : null;
        }
        if ($questions) {
            if (!$data['question_count']) $errors['question_count'] ??= 'Soru sayısını gir.';
            $values = array_intersect_key($data, self::RESULTS);
            $count = count(array_filter($values, static fn ($n) => $n !== null));
            if ($count && ($count !== 3 || array_sum($values) !== $data['question_count'])) {
                $errors['results'] = 'Doğru, yanlış ve boş sayılarını birlikte gir. Toplamları soru sayısına eşit olmalı.';
            }
        }
        if ($video && $data['video_title'] === null) $errors['video_title'] = 'İzlediğin videonun adını yaz.';
        $url = $data['video_url'];
        if ($url !== null && (!filter_var($url, FILTER_VALIDATE_URL)
            || !in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)
            || parse_url($url, PHP_URL_USER) !== null || str_contains($url, '\\'))) {
            $errors['video_url'] = 'http veya https ile başlayan bir video bağlantısı gir.';
        }
        return [$data, $errors];
    }
}
