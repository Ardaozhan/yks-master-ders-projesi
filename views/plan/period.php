<?php
declare(strict_types=1);
$sum = static fn (string $column): int => (int) array_sum(array_column($period, $column));
$questionTotal = $sum('questions');
$answered = $sum('correct') + $sum('wrong');
$detailed = $sum('detailed');
$daily = $view === 'plan/today';
$history = '/gecmis?'.http_build_query([
    'baslangic'=>$daily ? $date : $start->format('Y-m-d'),
    'bitis'=>$daily ? $date : $end->format('Y-m-d'),
    'tur'=>'questions',
]);
