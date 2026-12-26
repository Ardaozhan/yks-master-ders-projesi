<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, LearningEntry, View};
use App\Repositories\{HistoryRepository, LibraryRepository};

final class HistoryController
{
    /** Display journal entries and past plans with independent pagination. */
    public function index(): void
    {
        $filters = [];
        foreach (['baslangic', 'bitis', 'ders', 'konu'] as $key) {
            $filters[$key] = is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
        }
        foreach (['ders', 'konu'] as $key) {
            $id = filter_var($filters[$key], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $filters[$key] = $id === false ? '' : (string) $id;
        }
        $errors = [];
        foreach (['baslangic', 'bitis'] as $key) {
            $value = $filters[$key];
            $date = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)
                ? \DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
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
        $resource = null;
        if (isset($_GET['kaynak'])) {
            $id = filter_var($_GET['kaynak'], FILTER_VALIDATE_INT) ?: 0;
            $resource = (new LibraryRepository())->find($userId, $id);
            if (!$resource) {
                View::render('errors/404', [], 404);
                return;
            }
            $filters['kaynak'] = $id;
        }
        $kind = $_GET['tur'] ?? null;
        if (is_string($kind) && isset(LearningEntry::LABELS[$kind])) $filters['tur']=$kind;
        if (($_GET['serbest'] ?? '')==='1' && !$filters['ders'] && !$filters['konu']) $filters['serbest']=1;
        $query = $_GET['q'] ?? '';
        if (!is_string($query) || !mb_check_encoding($query, 'UTF-8') || mb_strlen($query) > 120 || str_contains($query, "\0")) {
            $errors['q'] = 'Geçerli bir arama metni gir. En fazla 120 karakter kullanabilirsin.';
        } elseif (trim($query) !== '') {
            $filters['q'] = trim($query);
        }
        $result = $_GET['sonuc'] ?? '';
        if (($filters['tur'] ?? 'questions') === 'questions' && in_array($result, ['detayli','eksik'], true)) {
            $filters['tur'] = 'questions';
            $filters['sonuc'] = $result;
        }
        $onlyRecords = isset($errors['q']) || $resource || isset($filters['tur']) || isset($filters['serbest']) || isset($filters['q']);
        $total = $onlyRecords ? 0 : $repo->count($userId, $filters);
        $page = min($page, max(1, (int) ceil($total / 20)));
        $hasData = $repo->count($userId, []) > 0;
        $plans = $onlyRecords ? [] : $repo->page($userId, $filters, $page);
        $subjects = $repo->subjects();
        $allTopics = $repo->topics();
        $topics = array_filter($allTopics, fn ($topic) => (string) $topic['subject_id'] === $filters['ders']);
        $sessionPage = max(1, min(100000, (int) ($_GET['oturum'] ?? 1)));
        $records = isset($errors['q']) ? [] : (new \App\Repositories\StudyRepository())->between($userId,
            $filters['baslangic'] ?: '1000-01-01', min($filters['bitis'] ?: date('Y-m-d'), date('Y-m-d')), $filters, $sessionPage);
        $moreRecords = count($records) > 20;
        $records = array_slice($records, 0, 20);
        $hasData = $hasData || (bool) $records;
        View::render('history/index', compact('resource','records','sessionPage','moreRecords','filters', 'page', 'total', 'hasData', 'plans', 'subjects', 'topics',
            'errors', 'allTopics'));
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
