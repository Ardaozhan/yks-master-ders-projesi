<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, PlanValidator, Session, View, Week};
use App\Repositories\{ExamRepository, GoalRepository, MistakeRepository, PlanRepository, StudyRepository, SummaryRepository, TopicRepository};
use DateTimeImmutable;

final class PlanController
{
    /** Display plans for the requested day. */
    public function today(): void
    {
        $date = is_string($_GET['tarih'] ?? null) ? $_GET['tarih'] : date('Y-m-d');
        $validator = new PlanValidator();
        if (isset($validator->plan(['date' => $date, 'target_minutes' => 5])['date'])) {
            $date = date('Y-m-d');
        }
        $day = new DateTimeImmutable($date);
        $plans = (new PlanRepository())->forDate($this->userId(), $date);
        $study = new StudyRepository();
        [$start, $end] = Week::range($date);
        $activity = (new SummaryRepository())->dailyActivity(
            $this->userId(),
            (int) $start->format('Y') < 1000 ? '1000-01-01' : $start->format('Y-m-d'),
            (int) $end->format('Y') > 9999 ? '9999-12-31' : $end->format('Y-m-d')
        );
        $records = $study->between($this->userId(), $date, $date);
        $prefs = $study->preferences($this->userId());
        $goal = (new GoalRepository())->profile($this->userId());
        $totals = PlanRepository::dailyTotals($plans);
        $totals['actual'] = array_sum(array_column($records, 'actual_minutes'));
        $errors = Session::pull('status_errors', []);
        $old = Session::pull('status_old', []);
        $exams = (new ExamRepository())->forDates($this->userId(), $date, $date);
        $due = $date === date('Y-m-d') ? (new MistakeRepository())->counts($this->userId())['due'] : 0;
        $topics = $date <= date('Y-m-d') ? (new TopicRepository())->labels() : [];
        View::render('plan/today', compact('topics', 'end', 'due', 'exams', 'goal', 'date', 'day', 'start', 'activity', 'plans', 'totals', 'records', 'prefs', 'errors', 'old'));
    }

    /** Display the new plan form. */
    public function create(): void
    {
        $this->form(null);
    }

    /** Create a plan for the current student. */
    public function store(): void
    {
        $this->save(null);
    }

    /** Display an owned plan for editing. */
    public function edit(): void
    {
        $plan = $this->owned($this->id($_GET));
        $this->form($plan);
    }

    /** Update an owned plan. */
    public function update(): void
    {
        $this->save($this->owned($this->id($_POST)));
    }

    /** Delete an owned plan. */
    public function delete(): void
    {
        $plan = $this->owned($this->id($_POST));
        if (input('confirm') !== 'yes') {
            View::render('plan/confirm', ['title'=>'Planı sil', 'plan'=>$plan]);
            return;
        }
        if (!(new PlanRepository())->delete((int) $plan['id'], $this->userId())) {
            $this->notFound();
        }
        Session::flash('message', 'Plan silindi.');
        redirect('/bugun?tarih=' . rawurlencode($plan['plan_date']));
    }

    /** Change an owned plan's status and study record. */
    public function status(): void
    {
        $plan = $this->owned($this->id($_POST));
        $note = array_key_exists('note', $_POST) ? input('note') : (string) ($plan['record_note'] ?? '');
        $data = ['status' => input('status'), 'actual_minutes' => input('actual_minutes'), 'note' => $note];
        $errors = (new PlanValidator())->status($data);
        if ($errors) {
            Session::flash('status_errors', $errors);
            Session::flash('status_old', $data + ['id' => $plan['id']]);
            redirect('/bugun?tarih=' . rawurlencode($plan['plan_date']));
        }
        try {
            $changed = (new PlanRepository())->changeStatus((int) $plan['id'], $this->userId(), $data);
        } catch (\DomainException $e) {
            Session::flash('message', $e->getMessage());
            redirect('/bugun?tarih=' . $plan['plan_date']);
        }
        if (!$changed) {
            $this->notFound();
        }
        $started = $data['status'] === 'in_progress';
        Session::flash('message', $started ? 'Çalışmaya başladın. Bitirdiğinde süreni ekle.' : 'Çalışma durumu güncellendi.');
        redirect('/bugun?tarih=' . rawurlencode($plan['plan_date']) . ($started ? '&plan=' . (int) $plan['id'] : ''));
    }

    private function save(?array $plan): void
    {
        $data = [
            'date' => input('date'), 'type' => input('type'), 'title' => input('title'),
            'request_key' => input('request_key') ?: null, 'subject_id' => input('subject_id'),
            'topic_id' => input('topic_id'), 'target_minutes' => input('target_minutes'), 'note' => input('note'),
        ];
        $repo = new PlanRepository();
        if (input('catalog') === '1') {
            $data['subject_id'] = $plan && (string) $plan['topic_id'] === $data['topic_id'] ? $plan['subject_id'] : null;
            foreach ((new TopicRepository())->catalog($data['type']) as $row) {
                if ((string) $row['id'] === $data['topic_id']) {
                    $data['subject_id'] = $row['subject_id'];
                    break;
                }
            }
        }
        $errors = (new PlanValidator())->prepare($data, $plan);
        if ($errors) {
            Session::flash('plan_errors', $errors);
            Session::flash('plan_old', $data);
            redirect($plan ? '/plan/duzenle?id=' . $plan['id'] : '/plan/yeni');
        }
        if ($plan && !$repo->update((int) $plan['id'], $this->userId(), $data)) {
            $this->notFound();
        }
        if (!$plan) {
            try {
                $repo->create($this->userId(), $data);
            } catch (\DomainException $e) {
                Session::flash('message', $e->getMessage());
                redirect('/bugun');
            }
        }
        Session::flash('message', $plan ? 'Plan güncellendi.' : 'Plan oluşturuldu.');
        redirect('/bugun?tarih=' . rawurlencode($data['date']));
    }

    private function form(?array $plan): void
    {
        $old = Session::pull('plan_old', []);
        $errors = Session::pull('plan_errors', []);
        $type = $old['type'] ?? (is_string($_GET['tur'] ?? null) ? $_GET['tur'] : ($plan ? ($plan['exam_type'] ?? 'free') : 'TYT'));
        $type = in_array($type, ['TYT', 'AYT', 'free'], true) ? $type : 'TYT';
        $groups = [];
        $activeIds = [];
        foreach ((new TopicRepository())->catalog($type) as $topic) {
            $groups[$topic['subject']][] = $topic;
            $activeIds[] = (int) $topic['id'];
        }
        if (!$old && isset($_GET['konu'])) {
            $old['topic_id'] = filter_var($_GET['konu'], FILTER_VALIDATE_INT) ?: 0;
        }
        $requestedDate = is_string($_GET['tarih'] ?? null) ? $_GET['tarih'] : date('Y-m-d');
        if (isset((new PlanValidator())->plan(['date' => $requestedDate, 'target_minutes' => 5])['date'])) {
            $requestedDate = date('Y-m-d');
        }
        $date = $old['date'] ?? (isset($_GET['tarih']) ? $requestedDate : ($plan['plan_date'] ?? $requestedDate));
        View::render('plan/form', compact('plan', 'old', 'errors', 'type', 'groups', 'activeIds', 'date'));
    }

    private function id(array $source): int
    {
        return filter_var($source['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
    }

    private function userId(): int
    {
        return (int) Auth::user()['id'];
    }

    private function owned(int $id): array
    {
        if ($id < 1) {
            $this->notFound();
        }
        $plan = (new PlanRepository())->findForUser($id, $this->userId());
        if (!$plan) {
            $this->notFound();
        }
        return $plan;
    }

    private function notFound(): never
    {
        View::render('errors/404', [], 404);
        exit;
    }
}
