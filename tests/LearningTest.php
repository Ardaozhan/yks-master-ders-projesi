<?php
declare(strict_types=1);

use App\Core\LearningEntry;
use App\Repositories\{LearningRepository, SummaryRepository};

$example = ['entry_kind'=>'questions', 'topic_id'=>'15', 'question_count'=>'30', 'studied_on'=>date('Y-m-d')];
[$values, $errors] = LearningEntry::validate($example, [15=>'Problemler']);
check(!$errors && $values['correct_answers'] === null && $values['actual_minutes'] === null, 'count only is not a zero score');
foreach ([
    ['question_count'=>'0'], ['question_count'=>'-2'], ['question_count'=>'2.9'], ['question_count'=>'10000'],
    ['question_count'=>['30']], ['studied_on'=>'2025-02-30'], ['studied_on'=>date('Y-m-d', strtotime('+1 day'))],
    ['topic_id'=>'-1'], ['topic_id'=>''], ['wrong_answers'=>'0'],
    ['correct_answers'=>'20','wrong_answers'=>'3','blank_answers'=>'5'],
    ['actual_minutes'=>'-4'], ['entry_kind'=>'time'], ['entry_kind'=>'video'],
    ['entry_kind'=>'video','video_title'=>'Test','video_url'=>'javascript:alert(1)'],
    ['entry_kind'=>'video','video_title'=>'Test','video_url'=>'https://user:pass@example.org/'],
] as $i=>$invalid) {
    [, $errors] = LearningEntry::validate($invalid + $example, [15=>'Problemler']);
    check((bool)$errors, 'invalid learning entry ' . $i);
}
[$values, $errors] = LearningEntry::validate(['correct_answers'=>'0','wrong_answers'=>'0','blank_answers'=>'30'] + $example, [15=>'Problemler']);
check(!$errors && $values['correct_answers']===0, 'explicit zero valid for all blanks');

if (!function_exists('apiRequest') || !is_file(dirname(__DIR__) . '/config/config.php')) return;
$db = App\Core\Database::connection();
$apiCookie = tempnam(__DIR__, 'cookie-');
$accounts = [];
$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
try {
    foreach (['reader','other'] as $name) {
        $email = $name . '-' . bin2hex(random_bytes(6)) . '@test.local';
        $db->prepare("INSERT INTO users (full_name,email,password_hash,role,student_type) VALUES (?,?,?,'student','graduate')")
            ->execute([$name, $email, password_hash('Password123', PASSWORD_DEFAULT)]);
        $accounts[$name] = (int) $db->lastInsertId();
        if ($name === 'reader') $loginEmail = $email;
    }
    [, , $login] = apiRequest('/giris');
    preg_match('/name="_csrf" value="([^"]+)"/', $login, $match);
    apiRequest('/giris','POST',http_build_query(['_csrf'=>$match[1],'email'=>$loginEmail,'password'=>'Password123']));
    [, , $day] = apiRequest('/bugun');
    check(!str_contains($day,'student.webp') && !str_contains($day,'agenda.min.js')
        && str_contains($day,'/gunluk?tur=questions') && str_contains($day,'/gunluk?tur=video')
        && str_contains($day,'/gunluk?tur=topic'), 'primary student actions without cover assets');
    preg_match('/name="csrf-token" content="([^"]+)"/', $day, $match);
    $csrf = $match[1];
    $postEntry = static fn (array $fields) => apiRequest('/gunluk','POST',http_build_query(
        $fields + ['_csrf'=>$csrf,'request_key'=>bin2hex(random_bytes(16)),'studied_on'=>$today]));
    $topic = (string)$db->query("SELECT id FROM topics WHERE name='Problemler' AND subject_id=2")->fetchColumn();
    $user = $accounts['reader'];
    foreach (LearningEntry::LABELS as $kind=>$label) {
        [$code, , $form] = apiRequest('/gunluk?tur='.$kind.'&konu='.$topic);
        check($code===200 && str_contains($form,'value="'.$topic.'" selected') &&
            str_contains($form,'name="entry_kind" value="'.$kind.'"') && !preg_match('/name="actual_minutes"[^>]*required/', $form),
            'optional duration and preselected topic ' . $kind);
    }
    $set = ['entry_kind'=>'questions','topic_id'=>$topic,'question_count'=>'30','resource'=>'Test 4',
        'correct_answers'=>'21','wrong_answers'=>'6','blank_answers'=>'3','request_key'=>bin2hex(random_bytes(16))];
    check($postEntry(['blank_answers'=>4]+$set)[0]===422, 'count mismatch rejected');
    check($postEntry(['_csrf'=>'bad']+$set)[0]===403, 'entry requires csrf');
    check($postEntry($set)[0]===302 && $postEntry($set)[0]===302, 'question duplicate safely replayed');
    $postEntry(['entry_kind'=>'questions','question_count'=>20,'topic_id'=>$topic]);
    $video = ['entry_kind'=>'video','topic_id'=>$topic,'video_title'=>'Ders <bir>','teacher'=>'Öğretmen',
        'video_url'=>'https://example.org/lesson?v=1&part=2','note'=>'<not>'];
    [$videoOnly, $videoErrors] = LearningEntry::validate(['entry_kind'=>'video', 'studied_on'=>$today, 'video_title'=>'Ders'], []);
    check(!$videoErrors && $videoOnly['topic_id']===null, 'video can be recorded by title alone');
    check($postEntry($video)[0]===302, 'video without minutes');
    check($postEntry(['entry_kind'=>'topic','topic_id'=>'custom','title'=>'Özel konu','resource'=>'Defter'])[0]===302,
        'custom topic without minutes');
    $summary = new SummaryRepository();
    $activity = $summary->dailyActivity($user, $today, $today)[$today];
    check((int)$activity['questions']===50 && (int)$activity['detailed']===30 && (int)$activity['videos']===1
        && (int)$activity['lessons']===1 && (int)$activity['actual']===0, 'mixed daily totals without double counting');
    foreach (['/bugun','/haftalik'] as $page) {
        [, , $html] = apiRequest($page);
        check(!str_contains($html, '0 dk çalıştın') && str_contains($html,'<dd>50</dd>') && str_contains($html,'30 sorunun sonucu var.')
            && str_contains($html,'İşaretlenenlerde doğruluk %78.'), 'weighted accuracy on ' . $page);
    }
    [, , $history] = apiRequest('/gecmis?ders=2&konu='.$topic);
    check(str_contains($history,'Ders &lt;bir&gt;') && str_contains($history,'&lt;not&gt;')
        && str_contains($history,'v=1&amp;part=2') && !str_contains($history, 'Özel konu'), 'safe filtered journal');
    $id = (int)$db->query("SELECT id FROM study_records WHERE user_id=$user AND question_count=30")->fetchColumn();
    $entries = new LearningRepository();
    $other = $accounts['other'];
    check(!$entries->find($other, $id) && !$summary->dailyActivity($other, $today, $today), 'entry visibility limited to owner');
    $entries->remove($other, $id);
    check((bool)$entries->find($user, $id), 'foreign delete cannot change entry');
    check(apiRequest('/calisma?record='.$id)[0]===404, 'duration editor cannot change learning entry');
    check($postEntry(['id'=>$id]+$video)[0]===422, 'changing entry type rejected');
    check($postEntry(['id'=>$id,'studied_on'=>$yesterday,'actual_minutes'=>12,'request_key'=>bin2hex(random_bytes(16))]+$set)[0]===302,
        'edit day and optional minutes');
    $days = $summary->dailyActivity($user, $yesterday, $today);
    check((int)$days[$yesterday]['actual']===12 && (int)$days[$today]['questions']===20, 'edit recomputes dates');
    check($postEntry(['id'=>$id,'remove'=>'yes'])[0]===302 && !$entries->find($user,$id)
        && !$summary->dailyActivity($user,$yesterday,$yesterday), 'delete recomputes totals');
} finally {
    foreach ($accounts as $accountId) {
        $db->prepare('DELETE FROM study_records WHERE user_id=?')->execute([$accountId]);
        $db->prepare('DELETE FROM users WHERE id=?')->execute([$accountId]);
    }
    unlink($apiCookie);
}
