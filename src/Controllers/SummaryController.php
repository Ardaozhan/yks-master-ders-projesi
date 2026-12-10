<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, View, Week};
use App\Repositories\{PlanRepository, SummaryRepository};
use InvalidArgumentException;

final class SummaryController
{
    /** Display the student's weekly study summary. */
    public function index(): void
    {
        $date = is_string($_GET['hafta'] ?? null) ? $_GET['hafta'] : date('Y-m-d');
        try {
            [$start, $end] = Week::range($date);
        } catch (InvalidArgumentException $error) {
            [$start, $end] = Week::range(date('Y-m-d'));
        }
        $userId = (int) Auth::user()['id'];
        $repo = new SummaryRepository();
        $first = $start->format('Y-m-d');
        $last = $end->format('Y-m-d');
        $totals = $repo->totals($userId, $first, $last);
        $subjects = $repo->bySubject($userId, $first, $last);
        $completed = $repo->completed($userId, $first, $last);
        $plans = (new PlanRepository())->forRange($userId, $first, $last);
        View::render('summary/index', compact('start', 'end', 'totals', 'subjects', 'completed', 'plans'));
    }
}
