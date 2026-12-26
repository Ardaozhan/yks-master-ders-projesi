<?php
declare(strict_types=1);

namespace App\Core;

use DomainException;

final class Mistake
{
    public const REASONS = ['knowledge'=>'Bilgi eksiği','attention'=>'Dikkat','calculation'=>'İşlem','time'=>'Süre','other'=>'Kendi açıklamam'];
    public const RESULTS = ['wrong'=>'Yanlış','blank'=>'Boş','right'=>'Doğru'];
    public const FILTERS = ['all'=>'Tümü','due'=>'Tekrar zamanı gelenler','open'=>'Henüz çözemediklerim','solved'=>'Doğru çözdüklerim'];

    /** Map an exam section to the subject labels in the editable catalogue, never hard-code topic IDs. */
    public static function matches(string $section, string $label): bool
    {
        [$exam,$subject] = array_pad(explode(' · ',$label,3),2,'');
        [$prefix,$key] = array_pad(explode('-',$section,2),2,'');
        if (strtoupper($prefix) !== $exam) return false;
        $subjects = match ($key) {
            'math'=>['Matematik','Geometri'], 'science'=>['Fizik','Kimya','Biyoloji'],
            'social'=>$prefix==='tyt' ? ['Tarih','Coğrafya','Felsefe','Din Kültürü'] : ['Tarih-2','Coğrafya-2','Felsefe Grubu','Din Kültürü'],
            'lit'=>['Edebiyat','Tarih-1','Coğrafya-1'],
            'history1'=>['Tarih-1'], 'history2'=>['Tarih-2'],'geography1'=>['Coğrafya-1'],'geography2'=>['Coğrafya-2'],
            default=>[ExamFormat::get($section)['sections'][$section][0] ?? ''],
        };
        return in_array($subject,$subjects,true);
    }

    private static function text(array $raw, string $key, int $limit): string
    {
        $value = $raw[$key] ?? '';
        if (!is_string($value) || !mb_check_encoding($value,'UTF-8') || mb_strlen(trim($value))>$limit) {
            throw new DomainException('Geçersiz alan. Metin uzunluklarını ve seçimlerini kontrol et.');
        }
        return trim($value);
    }

    private static function reviewDate(array $raw, ?string $existing = null): ?string
    {
        $date = self::text($raw,'review_on',10);
        if ($date==='') return null;
        if ($date===$existing) return $date;
        if ($date<date('Y-m-d') || !preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)
            || !checkdate((int)substr($date,5,2),(int)substr($date,8),(int)substr($date,0,4))) {
            throw new DomainException('Tekrar için bugün veya sonraki bir günü seç.');
        }
        return $date;
    }

    public static function entry(array $raw, array $topics, array $sources, ?array $current): array
    {
        $topic = self::text($raw,'topic_id',20);
        $custom = self::text($raw,'custom_topic',150);
        $source = self::text($raw,'source',75);
        $question = self::text($raw,'question',180);
        $reason = self::text($raw,'reason',20);
        $note = self::text($raw,'note',1000);
        $result = self::text($raw,'original_result',10);
        if (($topic==='') === ($custom==='') || ($topic!=='' && !isset($topics[$topic]))) {
            throw new DomainException('Listeden bir konu seç veya kendi konu adını yaz.');
        }
        if ($question==='') throw new DomainException('Soruyu bulabilmek için kısa bir başlık veya soru numarası yaz.');
        if (!isset(self::REASONS[$reason]) || !in_array($result,['wrong','blank'],true)) {
            throw new DomainException('İlk sonucu ve hata nedenini seç.');
        }
        if ($reason==='other' && $note==='') throw new DomainException('Hata nedenini not alanına yaz.');
        $link = $sources[$source] ?? null;
        if ($source!=='' && !$link) throw new DomainException('Deneme bölümü bulunamadı. Seçimi kontrol et.');
        if ($link && $topic!=='' && !self::matches($link['section_code'],$topics[$topic])) {
            throw new DomainException('Konu ile deneme bölümü uyuşmuyor. Aynı dersten bir konu seç.');
        }
        return ['topic_id'=>$topic!=='' ? (int)$topic : null, 'topic_label'=>$topics[$topic] ?? $custom,
            'exam_id'=>$link['exam_id'] ?? null, 'section_code'=>$link['section_code'] ?? null,
            'source_label'=>$link['source_label'] ?? null, 'question'=>$question, 'original_result'=>$result,
            'reason'=>$reason, 'note'=>$note, 'review_on'=>self::reviewDate($raw,$current['review_on'] ?? null)];
    }

    public static function attempt(array $raw): array
    {
        $result = self::text($raw,'result',10);
        if (!isset(self::RESULTS[$result])) throw new DomainException('Yeniden çözüm sonucunu seç.');
        return ['result'=>$result,'note'=>self::text($raw,'note',500),'review_on'=>self::reviewDate($raw)];
    }
}
