<?php
declare(strict_types=1);

namespace App\Core;

/** Public, read-only walkthrough. All rows are synthetic and independent of account data. */
final class ClassExample
{
    public static function report(int $days, ?int $member): ?array
    {
        $names = [1=>'Deniz A.',2=>'Ece K.',3=>'Mert T.',4=>'Selin Y.'];
        if ($member !== null && !isset($names[$member])) return null;
        $date = static fn (int $ago): string => date('Y-m-d',strtotime("-$ago days"));
        $subjects = [
            1=>['subject'=>'TYT Matematik','topic'=>'Problemler'],
            2=>['subject'=>'TYT Türkçe','topic'=>'Paragraf'],
            3=>['subject'=>'AYT Fizik','topic'=>'Kuvvet ve Hareket'],
        ];
        $zero = array_fill_keys(['questions','correct','wrong','blanks','videos','lessons'],0);
        $topics = $students = $activity = $exams = $participants = [];
        foreach ($names as $id=>$name) {
            $students[$id] = ['id'=>$id,'full_name'=>$name,'joined_at'=>$date(35),'classroom'=>'12-A',
                'last_study'=>null,'last_exam'=>null,'study_days'=>0,'exams'=>0] + $zero;
        }
        foreach ([
            [1,0,1,50,21,6,3,1,0], [1,1,2,32,27,4,1,0,0], [1,4,3,20,14,4,2,2,1],
            [2,1,1,30,22,5,3,1,0], [2,3,2,40,34,5,1,0,1], [3,2,3,0,0,0,0,3,1],
            [1,12,1,40,28,8,4,2,1], [2,11,3,24,18,6,0,0,1], [3,20,1,60,48,9,3,1,1],
            [4,9,2,32,0,0,0,0,1], [4,14,1,45,31,10,4,2,0],
        ] as [$id,$ago,$topic,$questions,$correct,$wrong,$blanks,$videos,$lessons]) {
            if ($ago >= $days || ($member !== null && $member!==$id)) continue;
            $activity[$id][$ago] = true;
            $participants[$topic][$id] = true;
            $students[$id]['last_study'] = max($students[$id]['last_study'],$date($ago));
            $students[$id]['study_days'] = count($activity[$id]);
            $topics[$topic] ??= $subjects[$topic]+$zero;
            $topics[$topic]['students'] = count($participants[$topic]);
            foreach (compact('questions','correct','wrong','blanks','videos','lessons') as $key=>$count) {
                $students[$id][$key] += $count;
                $topics[$topic][$key] += $count;
            }
        }
        foreach ([[1,2,325],[2,5,291],[1,10,304],[3,15,258],[4,16,266]] as [$id,$ago,$quarters]) {
            if ($ago >= $days) continue;
            $students[$id]['exams']++;
            $students[$id]['last_exam'] = max($students[$id]['last_exam'],$date($ago));
            if ($id===$member) $exams[] = ['taken_on'=>$date($ago),'format_label'=>'TYT','question_count'=>120,
                'missing'=>0,'quarters'=>$quarters];
        }
        return compact('students','topics','exams','member','days') + [
            'example'=>true,'class'=>1,'classes'=>[1=>['name'=>'12-A','students'=>4,'institution'=>'Örnek Anadolu Lisesi']],
            'student'=>$students[$member] ?? null,'start'=>$date($days-1),'title'=>'Örnek sınıf',
        ];
    }
}
