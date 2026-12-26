<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Session, View};
use App\Repositories\{GoalRepository, SubjectRepository};

final class GoalController
{
    public function index(): void
    {
        $user = (int) Auth::user()['id'];
        $repo = new GoalRepository();
        $profile = $repo->profile($user);
        $targets = $repo->targets($user);
        $catalog = new SubjectRepository();
        $subjects = [];
        foreach (['TYT','AYT'] as $exam) {
            foreach ($catalog->search($exam, '') as $row) $subjects[$row['id']] = $exam . ' · ' . $row['name'];
        }
        foreach ($targets as $id=>$row) $subjects[$id] ??= $row['exam_type'].' · '.$row['name'].' (arşiv)';
        $tracks = ['say'=>'Sayısal','ea'=>'Eşit ağırlık','soz'=>'Sözel','dil'=>'Dil','tyt'=>'Yalnız TYT'];
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $profile = [];
            foreach (['exam_year','track','university','department','target_rank'] as $field) {
                if (!is_string($_POST[$field] ?? null)) $errors['form'] = 'Eksik alan var. Sayfayı yenileyip yeniden dene.';
                $profile[$field] = input($field);
            }
            if ($profile['track'] !== '' && !isset($tracks[$profile['track']])) $errors['track'] = 'Listeden bir alan seç.';
            $year = $profile['exam_year'];
            if ($year !== '' && (!preg_match('/^[1-9][0-9]{3}$/D', $year) || $year < 2000 || $year > 2100)) {
                $errors['exam_year'] = 'Sınav yılını 2000–2100 arasında gir.';
            }
            $rank = $profile['target_rank'];
            if ($rank !== '' && !preg_match('/^[1-9][0-9]{0,7}$/D', $rank)) {
                $errors['target_rank'] = 'Sıralamanı nokta kullanmadan pozitif tam sayı olarak gir.';
            }
            foreach (['university','department'] as $field) {
                if (!mb_check_encoding($profile[$field], 'UTF-8') || mb_strlen($profile[$field]) > 120) {
                    $errors[$field] = 'Üniversite ve bölüm ayrı ayrı en fazla 120 karakter olabilir.';
                }
            }
            $submitted = $_POST['targets'] ?? [];
            if (!is_array($submitted)) {
                $errors['form'] = 'Ders hedeflerini kontrol et.';
                $submitted = [];
            }
            $changes = [];
            foreach ($submitted as $id=>$row) {
                if (!isset($subjects[$id]) || !is_array($row) || !is_string($row['weekly_questions'] ?? null)
                    || !is_string($row['target_net'] ?? null)) {
                    $errors['form'] = 'Geçersiz ders hedefi.';
                    continue;
                }
                $count = trim($row['weekly_questions']);
                $net = str_replace(',', '.', trim($row['target_net']));
                if ($count !== '' && !preg_match('/^[1-9][0-9]{0,5}$/D', $count)) {
                    $errors['q'.$id] = $subjects[$id] . ' için haftalık soru sayısını pozitif tam sayı olarak gir.';
                }
                if ($net !== '' && !preg_match('/^[0-9]{1,3}(?:\.[0-9]{1,2})?$/D', $net)) {
                    $errors['n'.$id] = $subjects[$id] . ' için hedef netini en fazla iki ondalık basamakla gir.';
                }
                $targets[$id] = $changes[$id] = ['weekly_questions'=>$count,'target_net'=>$net];
            }
            if (!$errors) {
                $repo->save($user, $profile, $changes);
                Session::flash('message', 'Hedeflerin güncellendi.');
                redirect('/hedefler');
            }
        }
        View::render('profile/goals', compact('profile','subjects','targets','tracks','errors') + ['title'=>'Hedeflerim'], $errors ? 422 : 200);
    }
}
