<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, ExamFormat, LearningEntry, Session, View};
use App\Repositories\{ExamRepository, MistakeRepository};
use DomainException;

final class ExamController
{
    public function index(): void
    {
        $user = (int) Auth::user()['id'];
        $repo = new ExamRepository();
        $series = [];
        foreach ($repo->series($user) as $group) {
            $series[self::key($group)] = $group;
        }
        $chosen = is_string($_GET['seri'] ?? null) && isset($series[$_GET['seri']]) ? $_GET['seri'] : '';
        $selected = $series[$chosen] ?? null;
        $chart = $selected ?? (reset($series) ?: null);
        $points = $chart ? array_reverse($repo->history($user,$chart,0,true)) : [];
        $page = filter_var($_GET['sayfa'] ?? 1, FILTER_VALIDATE_INT) ?: 1;
        $count = $selected ? $selected['attempts'] : array_sum(array_column($series,'attempts'));
        $page = max(1,min($page,(int)ceil($count / 12)));
        $exams = $repo->history($user, $selected, ($page - 1) * 12);
        $more = count($exams) > 12;
        $exams = array_slice($exams,0,12);
        View::render('exams/index', compact('series','chosen','chart','points','exams','more','page')
            + ['title'=>'Denemelerim']);
    }

    private static function key(array $exam): string
    {
        return $exam['format_code'].'-'.$exam['rules_year'].'-'.$exam['question_count'];
    }

    public function detail(): void
    {
        $user = (int) Auth::user()['id'];
        $repo = new ExamRepository();
        $exam = $repo->find($user, filter_var($_GET['id'] ?? null,FILTER_VALIDATE_INT) ?: 0);
        if (!$exam) {
            View::render('errors/404', [], 404);
            return;
        }
        $prior = $exam['missing'] ? null : $repo->history($user,$exam,0,true,$exam)[0] ?? null;
        $previous = $prior ? $repo->find($user,(int)$prior['id']) : null;
        $linked = (new MistakeRepository())->listing($user,'all','',0,(int)$exam['id'],1);
        View::render('exams/detail', compact('exam','previous','linked') + ['title'=>$exam['name'],'seriesKey'=>self::key($exam)]);
    }

    public function form(): void
    {
        $user = (int) Auth::user()['id'];
        $repo = new ExamRepository();
        $post = $_SERVER['REQUEST_METHOD'] === 'POST';
        $source = $post ? $_POST : $_GET;
        $exam = null;
        $editing = $post ? array_key_exists('id',$source) : str_ends_with(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/duzenle');
        if ($editing) {
            $exam = $repo->find($user, filter_var($source['id'] ?? null,FILTER_VALIDATE_INT) ?: 0);
            if (!$exam) {
                View::render('errors/404', [], 404);
                return;
            }
        }
        $code = $exam['format_code'] ?? ($source['tip'] ?? 'tyt');
        $format = is_string($code) ? ExamFormat::get($code) : null;
        if (!$format || ($exam && (int)$exam['rules_year'] !== ExamFormat::YEAR)) {
            View::render('errors/404', [], 404);
            return;
        }
        $length = array_sum(array_column($format['sections'],1));
        $suggested = filter_var($source['adet'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>999]]);
        if ($format['branch'] && $suggested) $length = $suggested;
        $day = $source['tarih'] ?? null;
        $values = $exam ?? ['taken_on'=>is_string($day) && LearningEntry::validDay($day) ? $day : date('Y-m-d'),'question_count'=>$length];
        $errors = [];
        $key = bin2hex(random_bytes(16));
        if ($post) {
            $values = array_filter($_POST,'is_string');
            $values['sections'] = [];
            foreach ($format['sections'] as $section=>$_) {
                $row = $_POST['sections'][$section] ?? [];
                $values['sections'][$section] = is_array($row) ? array_filter($row,'is_string') : [];
            }
            [$data,$errors] = ExamFormat::validate($code,$_POST);
            if (input('tip') !== $code) $errors['format'] = 'Deneme türü değiştirilemez.';
            $key = input('request_key');
            if (!$errors) {
                try {
                    $id = $repo->save($user, $exam ? (int)$exam['id'] : null, filter_var(input('revision'),FILTER_VALIDATE_INT) ?: 0, $data, $key);
                    Session::flash('message', $exam ? 'Deneme güncellendi.' : 'Deneme kaydedildi.');
                    redirect('/denemeler/sonuc?id='.$id);
                } catch (DomainException $e) {
                    $errors['conflict'] = $e->getMessage();
                    $key = bin2hex(random_bytes(16));
                }
            }
        }
        $title = $exam ? 'Denemeyi düzenle' : 'Deneme ekle';
        View::render('exams/form',compact('title','exam','format','values','code','errors','key'),$errors ? 422 : 200);
    }

    public function delete(): void
    {
        $user = (int) Auth::user()['id'];
        $repo = new ExamRepository();
        $id = filter_var(input('id'), FILTER_VALIDATE_INT) ?: 0;
        if (!$repo->find($user,$id)) {
            View::render('errors/404', [], 404);
            return;
        }
        if (input('confirm') !== 'yes') {
            View::render('errors/403', [], 403);
            return;
        }
        try {
            $repo->delete($user,$id,filter_var(input('revision'),FILTER_VALIDATE_INT) ?: 0);
            Session::flash('message','Deneme silindi.');
            redirect('/denemeler');
        } catch (DomainException $e) {
            Session::flash('message',$e->getMessage());
            redirect('/denemeler/sonuc?id='.$id);
        }
    }
}
