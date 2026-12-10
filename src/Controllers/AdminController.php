<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{AdminValidator, Session, View};
use App\Repositories\AdminRepository;

final class AdminController
{
    /** Display the catalog management page. */
    public function index(): void
    {
        $type = ($_GET['tur'] ?? '') === 'AYT' ? 'AYT' : 'TYT';
        $query = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        $page = max(1, min(1000000, (int) ($_GET['sayfa'] ?? 1)));
        $repo = new AdminRepository();
        $pages = max(1, (int) ceil($repo->count($type, $query) / 20));
        $page = min($page, $pages);
        $subjects = $repo->subjects($type, $query, $page);
        $selectedId = filter_var($_GET['ders'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $selected = $selectedId !== false ? $repo->find('subject', $selectedId) : null;
        if (!$selected || $selected['exam_type'] !== $type) {
            $selected = $subjects[0] ?? null;
        }
        $topics = $selected ? $repo->topics((int) $selected['id']) : [];
        $errors = Session::pull('admin_errors', []);
        $old = Session::pull('admin_old', []);
        $form = Session::pull('admin_form', '');
        View::render('admin/index', compact(
            'type', 'query', 'page', 'pages', 'subjects', 'selected', 'topics', 'errors', 'old', 'form'
        ));
    }

    /** Create a subject. */
    public function subject(): void
    {
        $this->save('subject', false);
    }

    /** Update a subject. */
    public function updateSubject(): void
    {
        $this->save('subject', true);
    }

    /** Create a topic. */
    public function topic(): void
    {
        $this->save('topic', false);
    }

    /** Update a topic. */
    public function updateTopic(): void
    {
        $this->save('topic', true);
    }

    /** Toggle the active state of a catalog entry. */
    public function toggle(): void
    {
        $type = input('type');
        $id = filter_var(input('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $repo = new AdminRepository();
        $item = $id !== false && in_array($type, ['subject', 'topic'], true) ? $repo->find($type, $id) : null;
        $subject = $item && $type === 'topic' ? $repo->find('subject', (int) $item['subject_id']) : $item;
        if (!$item || !$subject || !$repo->toggle($type, $id)) {
            Session::flash('message', 'Kayıt güncellenemedi.');
            redirect('/yonetim');
        }
        Session::flash('message', 'Durum güncellendi.');
        redirect('/yonetim?tur=' . $subject['exam_type'] . '&ders=' . $subject['id']);
    }

    private function save(string $type, bool $update): void
    {
        $repo = new AdminRepository();
        $id = $update ? filter_var(input('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : 0;
        $data = ['name' => trim(input('name')), 'sort_order' => input('sort_order'),
            'exam_type' => input('exam_type'), 'subject_id' => input('subject_id')];
        $subjectId = filter_var($data['subject_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $subject = $type === 'topic' && $subjectId !== false ? $repo->find('subject', $subjectId) : null;
        $errors = (new AdminValidator())->validate($data, $type === 'subject');
        if ($type === 'topic' && !$subject) {
            $errors['subject_id'] = 'Geçerli bir ders seçin.';
        }
        $existing = $update && $id !== false ? $repo->find($type, $id) : null;
        if ($update && !$existing) {
            $errors['id'] = 'Kayıt bulunamadı.';
        }
        if (!isset($errors['id']) && !isset($errors['name']) && !isset($errors['exam_type']) && !isset($errors['subject_id'])
            && $repo->duplicate($type, $data, $id)) {
            $errors['name'] = 'Bu ad zaten kullanılıyor.';
        }
        $examType = $subject['exam_type'] ?? (in_array($data['exam_type'], ['TYT', 'AYT'], true)
            ? $data['exam_type'] : 'TYT');
        $subjectId = $type === 'topic' ? ($subjectId ?: 0) : ($id ?: 0);
        if ($errors) {
            if ($type === 'subject' && $existing) {
                $examType = $existing['exam_type'];
            }
            Session::flash('admin_errors', $errors);
            Session::flash('admin_old', $data + ['id' => $id]);
            Session::flash('admin_form', $type . ($update ? '-' . $id : '-new'));
            Session::flash('message', 'Kayıt kaydedilemedi. Alanları kontrol edin.');
        } else {
            if ($type === 'topic') {
                $data['subject_id'] = $subjectId;
            }
            $savedId = $repo->save($type, $data, $id);
            $subjectId = $type === 'subject' ? $savedId : $subjectId;
            Session::flash('message', 'Kayıt kaydedildi.');
        }
        redirect('/yonetim?tur=' . $examType . '&ders=' . $subjectId);
    }
}
