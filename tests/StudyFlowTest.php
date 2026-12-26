<?php
declare(strict_types=1);

if (!function_exists('apiRequest') || !is_file(dirname(__DIR__) . '/config/config.php')) {
    return;
}
$apiCookie = tempnam(__DIR__, 'cookie-');
$db = App\Core\Database::connection();
$email = 'study-' . bin2hex(random_bytes(6)) . '@test.local';
$user = 0;
try {
    $db->prepare("INSERT INTO users (full_name,email,password_hash,role,student_type) VALUES (?,?,?,'student','graduate')")
        ->execute(['Study Test', $email, password_hash('Password123', PASSWORD_DEFAULT)]);
    $user = (int) $db->lastInsertId();
    [, , $home] = apiRequest('/');
    check(str_contains($home, 'Kurum girişi') && str_contains($home, 'Öğrenci girişi'), 'home entry links');
    check(str_contains($home, 'id="sample-correct" min="0" max="27" value="21" step="1"')
        && str_contains($home, 'Haftalık özeti gör') && str_contains($home, '21 doğru · 6 yanlış · 3 boş')
        && !str_contains($home, 'dakika') && str_contains($home, 'cover-mascot') && str_contains($home, '/kurum/ornek')
        && str_contains($home, 'id="okullar"'), 'question demo, mascot and classroom preview');
    check(str_contains($home, 'type="module"') && str_contains($home, 'landing.js')
        && !str_contains($home, 'agenda.min.js'), '3D bundle deferred on landing page');
    [, , $school] = apiRequest('/kurum');
    check(str_contains($school, 'action="/kurum"') && str_contains($school, 'name="password"')
        && !str_contains($school, '/kayit'), 'institution login without self registration');
    [, , $login] = apiRequest('/giris');
    foreach ([$login, $school] as $form) {
        check(str_contains($form,'class="login-mascot"') && str_contains($form, 'character.js')
            && str_contains($form, 'mascot.min.js') && str_contains($form, 'autocomplete="current-password"')
            && !str_contains($form, 'campus.webp'), 'mascot and password controls on login');
    }
    check(str_contains($home, 'mascot.min.js') && !str_contains($home, 'student-480.webp')
        && !str_contains($home, 'campus.webp'), 'landing page uses the shared model without the old covers');
    preg_match('/name="_csrf" value="([^"]+)"/', $login, $m);
    apiRequest('/giris','POST',http_build_query(['_csrf'=>$m[1],'email'=>$email,'password'=>'Password123']));
    [, , $intro] = apiRequest('/tanitim');
    check(str_contains($intro, 'Günlüğüme dön') && !str_contains($intro, '/kayit')
        && str_contains($intro, 'id="ornek"') && str_contains($intro, 'landing.js'), 'signed-in demo links back to plan');
    [, , $day] = apiRequest('/bugun');
    check(!str_contains($day, 'landing.js') && !str_contains($day, 'agenda.min.js'), 'demo stays off study pages');
    check(str_contains($day, 'Selam, <em>Study!</em>') && str_contains($day, 'Hızlı plan oluştur')
        && str_contains($day, 'student.js') && !str_contains($home, 'student.js'), 'student-only welcome and actions');
    check(substr_count($day, '<time datetime=') === 7 && substr_count($day, 'aria-current="date"') === 1, 'selected date in seven day strip');
    check(str_contains($day, 'data-mascot="') && str_contains($day, 'mascot.min.js')
        && !str_contains($day, 'src="/assets/js/mascot.min.js') && !str_contains($day, 'desk-960.webp')
        && str_contains($day, 'id="quick"') && str_contains($day, 'name="studied_on" value="'.date('Y-m-d').'"'),
        'student journal loads mascot separately and binds quick entry to the selected date');
    preg_match('/name="csrf-token" content="([^"]+)"/', $day, $m);
    $token = $m[1];
    $post = fn ($path,$fields) => apiRequest($path, 'POST', http_build_query(['_csrf'=>$token]+$fields));
    check($post('/tercihler',['days'=>[1,2],'subjects'=>[2],'minutes'=>'90'])[0] === 302
        && (new App\Repositories\StudyRepository())->preferences($user)['days'] === [1,2], 'save study preferences');
    $date = date('Y-m-d');
    $next = date('Y-m-d', strtotime('+1 day'));
    [, , $form] = apiRequest('/plan/yeni?tur=TYT');
    check(str_contains($form, 'Matematik · Problemler'), 'topic available without JavaScript');
    $topic = $db->query("SELECT id FROM topics WHERE name='Problemler' AND subject_id=2")->fetchColumn();
    $payload = ['catalog'=>'1','topic_id'=>$topic,'date'=>$date,'target_minutes'=>45,'type'=>'TYT','request_key'=>bin2hex(random_bytes(16))];
    $post('/plan',$payload);
    $post('/plan',$payload);
    $repo = new App\Repositories\PlanRepository();
    $plans = $repo->forDate($user,$date);
    check(count($plans) === 1, 'SSR plan create is idempotent');
    $id = $plans[0]['id'];
    check($post('/calisma',['plan'=>$id,'date'=>$next,'actual_minutes'=>25,'request_key'=>bin2hex(random_bytes(16))])[0] === 422, 'future session rejected');
    [, , $planned] = apiRequest('/bugun');
    preg_match('/<details class="quick-session".*?<\/form>/s', $planned, $quick);
    preg_match_all('/<input type="hidden" name="([^"]+)" value="([^"]*)"/', $quick[0] ?? '', $hidden);
    $fields = array_combine($hidden[1], $hidden[2]);
    check(($fields['_csrf'] ?? '') === $token && ($fields['date'] ?? '') === $date
        && (int) ($fields['plan'] ?? 0) === (int) $id && !empty($fields['request_key']), 'quick session bound to selected day and plan');
    $fields['actual_minutes'] = 20;
    check(apiRequest('/calisma','POST',http_build_query($fields))[0] === 302, 'quick session submitted from dashboard');
    apiRequest('/calisma','POST',http_build_query($fields));
    check((int)$repo->findForUser($id,$user)['actual_minutes'] === 20, 'quick session repeat is safe');
    [, , $day] = apiRequest('/bugun');
    check(str_contains($day, '25 dk kaldı') && str_contains($day, '20 dk çalıştın'), 'daily remaining duration');
    $move = ['id'=>$id,'from'=>$date,'to'=>$next,'request_key'=>bin2hex(random_bytes(16))];
    $post('/plan/tasi',$move);
    $post('/plan/tasi',$move);
    $future = $repo->forDate($user,$next);
    check(count($future)===1 && (int)$future[0]['target_minutes']===25, 'SSR carry once');
    check($post('/plan/sil',['id'=>$id])[0]===200 && $repo->findForUser($id,$user), 'requires delete confirmation');
    [, , $tomorrow] = apiRequest('/bugun?tarih='.$next);
    check(str_contains($tomorrow,'Planı düzenle') && !str_contains($tomorrow,'id="quick-session"')
        && !str_contains($tomorrow,'/calisma?'), 'future plans do not offer recording time');
    $summary = new App\Repositories\SummaryRepository();
    $activity = $summary->dailyActivity($user, $date, $next);
    check((int)$activity[$date]['target'] === 20 && (int)$activity[$date]['actual'] === 20
        && (int)$activity[$next]['target'] === 25 && (int)$activity[$next]['actual'] === 0, 'week splits carry by date');
    $post('/plan/sil',['id'=>$id,'confirm'=>'yes']);
    $post('/calisma',['date'=>$date,'title'=>'<Okuma>','actual_minutes'=>15,'request_key'=>bin2hex(random_bytes(16))]);
    [, , $history] = apiRequest('/gecmis');
    check(str_contains($history,'&lt;Okuma&gt;') && str_contains($history,'20 dk'), 'history retains detached and free sessions');
    check(str_contains($history, 'Son 7 gün') && str_contains($history, 'Son 30 gün'), 'history shortcuts');
    [, , $weekly] = apiRequest('/haftalik');
    check(str_contains($weekly,'Haftalık çalışma süren 3 sa.') && str_contains($weekly,'35 dakika çalışıldı, 0 dakika planlandı'),
        'weekly capacity and independent sessions');
    $progress = ['_csrf'=>$token,'type'=>'TYT','subject_id'=>2,'topic_id'=>$topic,'status'=>'done'];
    [$status, , $json] = apiRequest('/ilerleme','POST',http_build_query($progress),['Accept: application/json']);
    check($status===200 && json_decode($json,true)===['topic_id'=>(int)$topic,'status'=>'done'], 'inline topic update acknowledged');
    [, , $topics] = apiRequest('/ilerleme?tur=TYT&ders=2');
    check(str_contains($topics,'id="topic-query"') && str_contains($topics,'id="topic-row-'.$topic.'" data-progress="done"'),
        'topic persisted after inline update');
    $progress['status']='not_started';
    check($post('/ilerleme',$progress)[0]===302, 'topic status without JavaScript');
    $progress['_csrf']='invalid';
    check(apiRequest('/ilerleme','POST',http_build_query($progress),['Accept: application/json'])[0]!==200,
        'inline topic update requires CSRF');
    $post('/plan',['type'=>'free','date'=>$date,'title'=>'Deneme kontrolü','target_minutes'=>'30','request_key'=>bin2hex(random_bytes(16))]);
    check($repo->forDate($user,$date)[0]['topic_name']==='Deneme kontrolü','free study plan saved');
    [, , $free] = apiRequest('/bugun');
    check(str_contains($free, '35 dk çalıştın') && str_contains($free, 'Hedef 30 dk')
        && str_contains($free, 'value="30" max="30"'), 'over-target progress keeps true total');
    foreach (['/haftalik','/profil','/tercihler','/ilerleme','/calisma','/plan/yeni?tur=free'] as $url) {
        check(apiRequest($url)[0]===200, 'student page ' . $url);
    }
} finally {
    $db->prepare('DELETE FROM study_records WHERE user_id=?')->execute([$user]);
    $db->prepare('DELETE FROM study_plans WHERE user_id=?')->execute([$user]);
    $db->prepare('DELETE FROM student_topic_progress WHERE user_id=?')->execute([$user]);
    $db->prepare('DELETE FROM users WHERE id=?')->execute([$user]);
    unlink($apiCookie);
}
