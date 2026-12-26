<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Session, View};
use App\Repositories\{PlanRepository, ProgressRepository, SubjectRepository};

final class ProgressController
{
    /** Display progress for the selected subject. */
    public function index(): void
    {
        $type = is_string($_GET['tur'] ?? null) && $_GET['tur'] === 'AYT' ? 'AYT' : 'TYT';
        $subjects = (new SubjectRepository())->search($type, '');
        $subjectId = filter_var($_GET['ders'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $ids = array_map('intval', array_column($subjects, 'id'));
        if (!in_array($subjectId, $ids, true)) {
            $subjectId = $ids[0] ?? 0;
        }
        $topics = (new ProgressRepository())->forSubject((int) Auth::user()['id'], $subjectId);
        $error = Session::pull('progress_error', '');
        View::render('progress/index', compact('type', 'subjects', 'subjectId', 'topics', 'error'));
    }

    /** Save an active topic's progress. */
    public function store(): void
    {
        $type = input('type');
        $subjectId = (int) input('subject_id');
        $topicId = (int) input('topic_id');
        $status = input('status');
        $target = '/ilerleme?tur=' . rawurlencode($type) . '&ders=' . $subjectId;
        if (!in_array($status, ['not_started', 'in_progress', 'done'], true)
            || !(new PlanRepository())->activeTopic($topicId, $subjectId, $type)) {
            Session::flash('progress_error', 'Geçerli bir konu ve durum seçin.');
            redirect($target);
        }
        (new ProgressRepository())->set((int) Auth::user()['id'], $topicId, $status);
        if (($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json') {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['topic_id' => $topicId, 'status' => $status], JSON_THROW_ON_ERROR);
            return;
        }
        Session::flash('message', 'Konu durumu güncellendi.');
        redirect($target);
    }
}
