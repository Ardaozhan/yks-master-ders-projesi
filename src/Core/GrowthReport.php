<?php
declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;

final class GrowthReport
{
    private const EMPTY_TOTALS = [
        'questions'=>0,'video'=>0,'topic'=>0,'detailed'=>0,'correct'=>0,'wrong'=>0,'blank'=>0,
    ];

    public static function periods(DateTimeImmutable $today, int $days): array
    {
        $start = $today->modify('-'.($days-1).' days');
        return [
            'start'=>$start->format('Y-m-d'), 'end'=>$today->format('Y-m-d'),
            'previousStart'=>$start->modify("-$days days")->format('Y-m-d'),
            'previousEnd'=>$start->modify('-1 day')->format('Y-m-d'),
        ];
    }

    public static function percent(int $part, int $whole): string
    {
        if (!$whole) return '—';
        return '%'.rtrim(rtrim(number_format(100*$part/$whole,1,',',''),'0'),',');
    }

    private static function add(array &$total, array $row): void
    {
        if ($row['entry_kind'] !== 'questions') {
            $total[$row['entry_kind']]++;
            return;
        }
        $total['questions'] += (int)$row['question_count'];
        if ($row['correct_answers']===null) return;
        $total['detailed'] += (int)$row['question_count'];
        $total['correct'] += (int)$row['correct_answers'];
        $total['wrong'] += (int)$row['wrong_answers'];
        $total['blank'] += (int)$row['blank_answers'];
    }

    /** Inputs are ordered by study day, then insertion ID, newest first. */
    public static function activity(array $range, array $records): array
    {
        $daily = $subjects = $videos = $practice = [];
        $current = $previous = self::EMPTY_TOTALS;
        $unlinked = 0;
        $end = new DateTimeImmutable($range['end']);
        for ($day=new DateTimeImmutable($range['start']); $day<=$end; $day=$day->modify('+1 day')) {
            $daily[$day->format('Y-m-d')] = self::EMPTY_TOTALS;
        }
        foreach ($records as $row) {
            $date = $row['studied_on'];
            if ($date < $range['start']) {
                self::add($previous,$row);
                continue;
            }
            self::add($current,$row);
            self::add($daily[$date],$row);
            $subject = $row['subject_id'] ?? 0;
            $subjects[$subject] ??= self::EMPTY_TOTALS + ['label'=>$subject
                ? $row['exam_type'].' · '.$row['subject_name'] : 'Ders seçilmemiş'];
            self::add($subjects[$subject],$row);
            $topic = $row['topic_id'];
            if ($row['entry_kind']==='video') {
                if (!$topic) $unlinked++;
                else $videos[$topic] ??= $row;
            } elseif ($row['entry_kind']==='questions' && $topic) {
                $practice[$topic] ??= $row;
            }
        }
        uasort($subjects,static fn ($a,$b) => [$b['questions'],$b['video'],$b['topic']] <=> [$a['questions'],$a['video'],$a['topic']]);
        foreach ($videos as $topic=>&$video) {
            $question = $practice[$topic] ?? null;
            $video['practice'] = $question && $question['studied_on'] >= $video['studied_on'] ? $question : null;
        }
        unset($video);
        return compact('current','previous','daily','subjects','videos','unlinked');
    }

    /** A partial result never serves as an endpoint. Each group retains its source links. */
    public static function exams(array $exams): array
    {
        $series = [];
        foreach ($exams as $exam) {
            $key = $exam['format_code'].'-'.$exam['rules_year'].'-'.$exam['question_count'];
            $series[$key] ??= ['label'=>$exam['format_label'].' · '.$exam['question_count'].' soru · '.$exam['rules_year'],
                'complete'=>[],'partial'=>[]];
            $series[$key][$exam['missing'] ? 'partial' : 'complete'][] = $exam;
        }
        return $series;
    }

    public static function suggestions(array $videos, array $overdue, string $today): array
    {
        $groups = ['active'=>[], 'hidden'=>[]];
        foreach (['review'=>$overdue,'video'=>$videos] as $type=>$rows) {
            foreach ($rows as $row) {
                if ($type==='video' && $row['practice']) continue;
                $version = $type==='video' ? $row['topic_id'].'-'.$row['studied_on'] : (string)$row['revision'];
                $hidden = $row['source_version']===$version && (!$row['hidden_until'] || $row['hidden_until']>$today);
                $key = $type.'-'.$row['id'];
                $groups[$hidden ? 'hidden' : 'active'][$key] = $row + ['type'=>$type,'version'=>$version];
            }
        }
        return $groups;
    }
}
