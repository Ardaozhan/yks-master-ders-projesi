<?php

declare(strict_types=1);

use App\Repositories\PlanRepository;

check(PlanRepository::dailyTotals([]) === ['plans' => 0, 'completed' => 0, 'target' => 0, 'actual' => 0],
    'daily totals empty');
check(PlanRepository::dailyTotals([
    ['status' => 'completed', 'target_minutes' => 60, 'actual_minutes' => 45],
    ['status' => 'planned', 'target_minutes' => 30, 'actual_minutes' => null],
]) === ['plans' => 2, 'completed' => 1, 'target' => 90, 'actual' => 45], 'daily totals mixed');
