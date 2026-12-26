<?php
declare(strict_types=1);

namespace App\Core;

final class ExamFormat
{
    public const YEAR = 2026;

    // Counts refer to scored questions. Alternative question sets are mutually exclusive.
    private const TESTS = [
        'tyt-tr'=>['Türkçe',40], 'tyt-social'=>['Sosyal Bilimler',20],
        'tyt-math'=>['Temel Matematik',40], 'tyt-science'=>['Fen Bilimleri',20],
        'ayt-lit'=>['Türk Dili ve Edebiyatı – Sosyal Bilimler 1',40],
        'ayt-social'=>['Sosyal Bilimler 2',40], 'ayt-math'=>['Matematik',40],
        'ayt-science'=>['Fen Bilimleri',40],
    ];
    private const FULL = [
        'tyt'=>['TYT · Tam deneme', ['tyt-tr','tyt-social','tyt-math','tyt-science']],
        'ayt-say'=>['AYT · Sayısal', ['ayt-math','ayt-science']],
        'ayt-ea'=>['AYT · Eşit ağırlık', ['ayt-lit','ayt-math']],
        'ayt-soz'=>['AYT · Sözel', ['ayt-lit','ayt-social']],
        'ayt-all'=>['AYT · Dört test', ['ayt-lit','ayt-social','ayt-math','ayt-science']],
    ];
    // Branch exam lengths are editable, including publisher-specific formats.
    private const BRANCHES = [
        'tyt-geo'=>['Geometri',10], 'tyt-physics'=>['Fizik',7], 'tyt-chem'=>['Kimya',7],
        'tyt-bio'=>['Biyoloji',6], 'tyt-history'=>['Tarih',5], 'tyt-geography'=>['Coğrafya',5],
        'tyt-phil'=>['Felsefe',5], 'tyt-religion'=>['Din Kültürü',5],
        'ayt-geo'=>['Geometri',10], 'ayt-physics'=>['Fizik',14], 'ayt-chem'=>['Kimya',13],
        'ayt-bio'=>['Biyoloji',13], 'ayt-literature'=>['Edebiyat',24], 'ayt-history1'=>['Tarih 1',10],
        'ayt-geography1'=>['Coğrafya 1',6], 'ayt-history2'=>['Tarih 2',11], 'ayt-geography2'=>['Coğrafya 2',11],
        'ayt-phil'=>['Felsefe Grubu',12], 'ayt-religion'=>['Din Kültürü',6],
    ];

    public static function formats(): array
    {
        $groups = ['Genel denemeler'=>[], 'TYT branş'=>[], 'AYT branş'=>[]];
        foreach (self::FULL as $code=>[$label,$keys]) {
            $groups['Genel denemeler'][$code] = $label;
        }
        foreach (self::TESTS + self::BRANCHES as $code=>[$label]) {
            $exam = strtoupper(substr($code,0,3));
            $groups[$exam.' branş'][$code] = $exam.' · '.$label;
        }
        return $groups;
    }

    public static function get(string $code): ?array
    {
        if (isset(self::FULL[$code])) {
            [$label,$keys] = self::FULL[$code];
            $sections = [];
            foreach ($keys as $id) $sections[$id] = self::TESTS[$id];
            return ['label'=>$label,'branch'=>false,'sections'=>$sections];
        }
        $single = self::TESTS[$code] ?? self::BRANCHES[$code] ?? null;
        if (!$single) return null;
        return ['label'=>strtoupper(substr($code,0,3)).' · '.$single[0],'branch'=>true,'sections'=>[$code=>$single]];
    }

    /** Store integer answer counts. Quarter units also represent negative results exactly. */
    public static function quarters(int $correct, int $wrong): int
    {
        return 4 * $correct - $wrong;
    }

    public static function net(int $quarters, bool $signed = false): string
    {
        return ($signed && $quarters > 0 ? '+' : '') . number_format($quarters / 4, 2, ',', '');
    }

    /** Empty rows are missing results. Two explicit zeroes mean every question was left blank. */
    public static function validate(string $code, array $raw): array
    {
        $format = self::get($code);
        if (!$format) return [[], ['format'=>'Geçerli bir deneme türü seç.']];
        $errors = [];
        $text = static function ($value): string {
            return is_string($value) && mb_check_encoding($value,'UTF-8') ? trim($value) : '';
        };
        $data = ['format_code'=>$code, 'rules_year'=>self::YEAR, 'format_label'=>$format['label'],
            'taken_on'=>$text($raw['taken_on'] ?? ''), 'sections'=>[], 'question_count'=>0];
        if (!LearningEntry::validDay($data['taken_on'])) $errors['taken_on'] = 'Bugün veya geçmiş bir gün seç.';
        foreach (['name'=>140,'publisher'=>120,'note'=>500] as $field=>$limit) {
            $value = $raw[$field] ?? '';
            $data[$field] = $text($value);
            if (!is_string($value) || !mb_check_encoding($value,'UTF-8') || mb_strlen($data[$field]) > $limit) {
                $errors[$field] = "En fazla $limit karakter yazabilirsin.";
            }
        }
        if ($data['name'] === '') $errors['name'] = 'Denemeye bir ad ver.';
        $rows = $raw['sections'] ?? [];
        if (!is_array($rows) || array_diff_key($rows, $format['sections'])) {
            $errors['sections'] = 'Bölümler seçilen deneme türüyle eşleşmiyor.';
            $rows = [];
        }
        $entered = 0;
        foreach ($format['sections'] as $key=>[$label,$size]) {
            if ($format['branch']) {
                $length = $text($raw['question_count'] ?? '');
                if (!ctype_digit($length) || (int)$length < 1 || (int)$length > 999) {
                    $errors['question_count'] = 'Branş denemesi 1–999 soru olabilir.';
                } else {
                    $size = (int)$length;
                }
            }
            $data['question_count'] += $size;
            $result = ['section_code'=>$key,'section_label'=>$label,'question_count'=>$size,
                'correct_answers'=>null,'wrong_answers'=>null,'blank_answers'=>null];
            $row = $rows[$key] ?? [];
            if (!is_array($row)) {
                $errors[$key] = $label.' için geçersiz sonuç.';
                continue;
            }
            foreach (LearningEntry::RESULTS as $field=>$_) {
                $value = $row[$field] ?? '';
                if (!is_string($value) || !mb_check_encoding($value,'UTF-8')
                    || (trim($value) !== '' && (!ctype_digit(trim($value)) || (int)$value > $size))) {
                    $errors[$key] = "$label için 0 ile $size arasında tam sayı gir.";
                } elseif (trim($value) !== '') {
                    $result[$field] = (int)$value;
                }
            }
            $right = $result['correct_answers'];
            $wrong = $result['wrong_answers'];
            $blank = $result['blank_answers'];
            if ($right !== null || $wrong !== null || $blank !== null) {
                if ($right === null || $wrong === null) {
                    $errors[$key] ??= "$label için doğru ve yanlış sayısını birlikte gir.";
                } elseif ($right + $wrong > $size || ($blank !== null && $right + $wrong + $blank !== $size)) {
                    $errors[$key] ??= "$label için doğru, yanlış ve boş toplamı $size olmalı.";
                } else {
                    $result['blank_answers'] = $size - $right - $wrong;
                    $entered++;
                }
            }
            $data['sections'][$key] = $result;
        }
        if (!$entered && !$errors) $errors['sections'] = 'En az bir bölümün doğru ve yanlış sayısını gir.';
        return [$data,$errors];
    }
}
