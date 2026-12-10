<?php

declare(strict_types=1);

$planValidator = new App\Core\PlanValidator();
$validPlan = ['date' => '2026-11-22', 'target_minutes' => '5', 'note' => ''];
check($planValidator->plan($validPlan) === [], 'plan valid lower boundary');
check($planValidator->plan($validPlan + []) === [], 'plan accepts valid date');
check($planValidator->plan(array_merge($validPlan, ['target_minutes' => '600'])) === [], 'target upper boundary');
check(isset($planValidator->plan(array_merge($validPlan, ['target_minutes' => '4']))['target_minutes']),
    'target too low');
check(isset($planValidator->plan(array_merge($validPlan, ['target_minutes' => '601']))['target_minutes']),
    'target too high');
check(isset($planValidator->plan(array_merge($validPlan, ['date' => '2026-02-30']))['date']), 'invalid date');
check(isset($planValidator->plan(array_merge($validPlan, ['note' => str_repeat('a', 256)]))['note']), 'note too long');
check(isset($planValidator->status(['status' => 'completed', 'actual_minutes' => '', 'note' => ''])['actual_minutes']),
    'completed needs actual');
check($planValidator->status(['status' => 'completed', 'actual_minutes' => '600', 'note' => '']) === [],
    'completed valid actual');
check($planValidator->status(['status' => 'in_progress', 'actual_minutes' => '', 'note' => '']) === [],
    'in progress actual optional');
check(App\Core\Duration::formatMinutes(90) === '1 sa 30 dk', 'duration hours and minutes');
check(App\Core\Duration::formatMinutes(45) === '45 dk', 'duration minutes');
