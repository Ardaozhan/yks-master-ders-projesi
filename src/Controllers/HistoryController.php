<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, View};
use App\Repositories\{HistoryRepository, SubjectRepository, TopicRepository};

final class HistoryController
{
    /** Display filtered and paginated past plans. */
    public function index(): void
    {
        $filters = [];
        foreach (['baslangic', 'bitis', 'ders', 'konu'] as $key) {
            $filters[$key] = is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
        }
        $errors = [];
        foreach (['baslangic', 'bitis'] as $key) {
            $value = $filters[$key];
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
            if ($value !== '' && (!$date || $date->format('Y-m-d') !== $value)) {
                $errors[$key] = 'Geçerli bir tarih girin.';
                $filters[$key] = '';
            }
        }
        if ($filters['baslangic'] !== '' && $filters['bitis'] !== '' && $filters['baslangic'] > $filters['bitis']) {
            $errors['bitis'] = 'Bitiş tarihi başlangıçtan önce olamaz.';
            $filters['baslangic'] = $filters['bitis'] = '';
        }
        $page = max(1, min(1000000, (int) ($_GET['sayfa'] ?? 1)));
        $repo = new HistoryRepository();
        $userId = (int) Auth::user()['id'];
        $total = $repo->count($userId, $filters);
        $page = min($page, max(1, (int) ceil($total / 20)));
        $hasData = $repo->count($userId, []) > 0;
        $plans = $repo->page($userId, $filters, $page);
        $subjectsRepo = new SubjectRepository();
        $subjects = array_merge($subjectsRepo->search('TYT', ''), $subjectsRepo->search('AYT', ''));
        $topics = (new TopicRepository())->forSubject((int) $filters['ders']);
        View::render('history/index', compact('filters', 'page', 'total', 'hasData', 'plans', 'subjects', 'topics',
            'errors'));
    }

    /** Display an owned past plan and its study record. */
    public function detail(): void
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $plan = (new HistoryRepository())->findForUser($id, (int) Auth::user()['id']);
        if (!$plan) {
            View::render('errors/404', [], 404);
            return;
        }
        View::render('history/detail', compact('plan'));
    }
}
