<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, View, Week};
use App\Repositories\{ExamRepository, GoalRepository, PlanRepository, StudyRepository, SummaryRepository};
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
        $first = (int) $start->format('Y') < 1000 ? '1000-01-01' : $start->format('Y-m-d');
        $last = (int) $end->format('Y') > 9999 ? '9999-12-31' : $end->format('Y-m-d');
        $activity = $repo->dailyActivity($userId, $first, $last);
        $prefs = (new StudyRepository())->preferences($userId);
        $capacity = count($prefs['days'] ?? []) * (int) ($prefs['minutes'] ?? 0);
        $totals = $repo->totals($userId, $first, $last);
        $subjects = $repo->bySubject($userId, $first, $last);
        $isCurrentWeek = $first <= date('Y-m-d') && date('Y-m-d') <= $last;
        $targets = $isCurrentWeek ? (new GoalRepository())->targets($userId) : [];
        $completed = $repo->completed($userId, $first, $last);
        $plans = (new PlanRepository())->forRange($userId, $first, $last);
        $exams = (new ExamRepository())->forDates($userId, $first, $last);
        View::render('summary/index', compact('exams', 'start', 'end', 'targets', 'isCurrentWeek', 'activity', 'capacity', 'totals', 'subjects', 'completed', 'plans'));
    }
}
