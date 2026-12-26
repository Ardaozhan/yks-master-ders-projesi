<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, PlanValidator, Session, View};
use App\Repositories\{PlanRepository, StudyRepository, SubjectRepository};
use DomainException;

final class StudyController
{
    public function carry(): void
    {
        $user = (int) Auth::user()['id'];
        $from = input('from');
        $to = input('to');
        $id = filter_var(input('id'), FILTER_VALIDATE_INT);
        if (!$id || !(new PlanRepository())->findForUser($id, $user)) {
            View::render('errors/404', [], 404);
            return;
        }
        if (!$this->validDate($from) || !$this->validDate($to) || $to <= $from) {
            Session::flash('message', 'Planın tarihinden sonraki bir gün seçin.');
            redirect('/bugun');
        }
        try {
            (new PlanRepository())->carry($id, $user, $from, $to, input('request_key'));
            Session::flash('message', 'Kalan süre ' . date('d.m.Y', strtotime($to)) . ' gününe taşındı.');
            redirect('/bugun?tarih=' . $to);
        } catch (DomainException $e) {
            Session::flash('message', $e->getMessage());
            redirect('/bugun?tarih=' . $from);
        }
    }

    public function session(): void
    {
        $user = (int) Auth::user()['id'];
        $repo = new StudyRepository();
        $post = $_SERVER['REQUEST_METHOD'] === 'POST';
        $source = $post ? $_POST : $_GET;
        $plan = $record = null;
        if (isset($source['record'])) {
            $record = $repo->record($user, filter_var($source['record'], FILTER_VALIDATE_INT) ?: 0);
            if (!$record) {
                View::render('errors/404', [], 404);
                return;
            }
        } elseif (isset($source['plan'])) {
            $plan = (new PlanRepository())->findForUser(filter_var($source['plan'], FILTER_VALIDATE_INT) ?: 0, $user);
            if (!$plan) {
                View::render('errors/404', [], 404);
                return;
            }
        }
        $today = date('Y-m-d');
        $requested = $source['date'] ?? $record['studied_on'] ?? $today;
        $date = $post ? input('date') : ($this->validDate($requested) ? min($requested, $today) : $today);
        $title = $record ? 'Çalışmayı düzenle' : 'Çalışma kaydet';
        $errors = [];
        $minutes = $post ? input('actual_minutes') : ($record['actual_minutes'] ?? '');
        $note = $post ? input('note') : ($record['note'] ?? '');
        $name = $post ? input('title') : '';
        $key = $post ? input('request_key') : bin2hex(random_bytes(16));
        if ($post) {
            $data = ['actual_minutes'=>$minutes, 'note'=>$note, 'date'=>$date, 'title'=>$name,
                'plan_id'=>$plan['id'] ?? null, 'finished'=>input('finished') === '1'];
            $errors = (new PlanValidator())->status($data + ['status'=>'completed']);
            if (!$this->validDate($date) || $date > $today) {
                $errors['date'] = 'Bugünü veya geçmiş bir günü seçin.';
            }
            if (!$plan && !$record && ($name === '' || mb_strlen($name) > 150)) {
                $errors['title'] = 'Çalışma adını 1 ile 150 karakter arasında yazın.';
            }
            if ($record && input('remove') === 'yes') {
                $repo->revise($user, (int) $record['id'], null);
                Session::flash('message', 'Çalışma kaydı silindi.');
                redirect('/bugun?tarih=' . $record['studied_on']);
            }
            if (!$errors) {
                try {
                    if ($record) {
                        $repo->revise($user, (int) $record['id'], $data);
                    } else {
                        $repo->add($user, $data, $key);
                    }
                    Session::flash('message', (int) $minutes . ' dakikalık çalışma kaydedildi.');
                    $focus = $plan && !$data['finished'] ? '&plan=' . (int) $plan['id'] : '';
                    redirect('/bugun?tarih=' . $date . $focus);
                } catch (DomainException $e) {
                    $errors['request'] = $e->getMessage();
                    $key = bin2hex(random_bytes(16));
                }
            }
        }
        View::render('plan/session', compact('title','plan','record','key','date','today','name','minutes','note','errors'),
            $errors ? 422 : 200);
    }

    public function preferences(): void
    {
        $user = (int) Auth::user()['id'];
        $repo = new StudyRepository();
        $subjects = new SubjectRepository();
        $choices = array_merge($subjects->search('TYT', ''), $subjects->search('AYT', ''));
        $prefs = $repo->preferences($user);
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (input('skip') === '1') {
                if (!$prefs) {
                    $repo->configure($user, [], [], null);
                }
                redirect('/bugun');
            }
            $selected = static function (string $key, array $allowed): array {
                $values = is_array($_POST[$key] ?? null) ? array_filter($_POST[$key], 'is_string') : [];
                return array_values(array_intersect(array_map('intval', $allowed), $values));
            };
            $days = $selected('days', range(1,7));
            $ids = $selected('subjects', array_column($choices, 'id'));
            $minutes = input('minutes');
            $prefs = ['subjects'=>$ids, 'days'=>$days, 'minutes'=>$minutes];
            if (($days || $minutes !== '') && (!$days || !filter_var($minutes, FILTER_VALIDATE_INT,
                ['options'=>['min_range'=>1, 'max_range'=>1440]]))) {
                $error = 'En az bir gün ve 1 ile 1440 dakika arasında bir süre seçin.';
            } else {
                $repo->configure($user, $ids, $days, $minutes === '' ? null : (int) $minutes);
                Session::flash('message', 'Çalışma tercihlerin kaydedildi.');
                redirect('/bugun');
            }
        }
        View::render('plan/preferences', ['title'=>'Çalışma tercihleri'] + compact('choices','prefs','error'));
    }

    private function validDate(mixed $date): bool
    {
        return is_string($date) && !isset((new PlanValidator())->plan(['date'=>$date,'target_minutes'=>5])['date']);
    }
}
