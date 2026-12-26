<?php
declare(strict_types=1);

use App\Repositories\{GoalRepository, LibraryRepository};

if (!function_exists('apiRequest') || !is_file(dirname(__DIR__).'/config/config.php')) return;
$db = App\Core\Database::connection();
$apiCookie = tempnam(__DIR__, 'cookie-');
$accounts = [];
$library = new LibraryRepository();
$goals = new GoalRepository();
try {
    foreach (['owner','visitor'] as $person) {
        $email = 'library-' . bin2hex(random_bytes(6)) . '@test.local';
        $db->prepare("INSERT INTO users (full_name,email,password_hash,role,student_type) VALUES (?,?,?,'student','graduate')")
            ->execute([$person,$email,password_hash('Password123',PASSWORD_DEFAULT)]);
        $accounts[$person] = ['id'=>(int)$db->lastInsertId(),'email'=>$email,'name'=>$person];
    }
    $login = static function ($account) {
        [, , $page] = apiRequest('/giris');
        if (str_contains($page, 'Çıkış yaptınız.')) [, , $page] = apiRequest('/giris');
        preg_match('/name="_csrf" value="([^"]+)"/', $page, $m);
        apiRequest('/giris','POST',http_build_query(['_csrf'=>$m[1],'email'=>$account['email'],'password'=>'Password123']));
        [$status, , $page] = apiRequest('/bugun');
        check($status === 200 && str_contains($page, 'Merhaba, '.$account['name']),
            'authenticated library test account');
        preg_match('/name="csrf-token" content="([^"]+)"/',$page,$m);
        return $m[1];
    };
    check(apiRequest('/kitaplik')[0]===302 && apiRequest('/hedefler')[0]===302,'library and goals require login');
    $token = $login($accounts['owner']);
    $post = static function ($route, $params) use (&$token) {
        return apiRequest($route,'POST',http_build_query($params + ['_csrf'=>$token,'request_key'=>bin2hex(random_bytes(16))]));
    };
    $user = $accounts['owner']['id'];
    $topic = (int)$db->query("SELECT id FROM topics WHERE subject_id=2 AND name='Problemler'")->fetchColumn();
    $profile = ['track'=>'say','exam_year'=>'2027','university'=>'Örnek Üniversite','department'=>'Tıp','target_rank'=>'12000',
        'targets'=>[2=>['target_net'=>'32,25','weekly_questions'=>'100']]];
    check($post('/hedefler',$profile)[0]===302 && $goals->targets($user)[2]['target_net']==='32.25','decimal net accepted');
    check(str_contains(apiRequest('/bugun')[2], 'Örnek Üniversite · Tıp · İlk 12.000'), 'personal goal on journal');
    check(str_contains(apiRequest('/hedefler')[2],'value="32,25"'), 'goals editable after reload');
    check($post('/hedefler',['target_rank'=>0]+$profile)[0]===422 && $goals->profile($user)['target_rank']==12000,
        'invalid profile cannot overwrite saved goals');
    check($post('/hedefler',['targets'=>[99999999=>['target_net'=>'2','weekly_questions'=>'10']]]+$profile)[0]===422,
        'unknown goal subject rejected');
    $base = ['kind'=>'book','name'=>'Problem <Seti>','edition'=>'2027','topic_id'=>$topic,'unit'=>'page',
        'total_units'=>250,'completed_units'=>65,'private_note'=>'Özel not <ders>'];
    $create = '/kitaplik/kaynak';
    $update = '/kitaplik/guncelle';
    check(str_contains(apiRequest($create)[2], 'name="completed_units"'), 'resource form available');
    check($post($create,['_csrf'=>'bad']+$base)[0]===403,'library rejects invalid csrf');
    check($post($create,['completed_units'=>251]+$base)[0]===422,'progress limited to total');
    check($post($create,['link'=>'javascript:alert(1)']+$base)[0]===422,'resource url validation');
    check($post($create,['kind'=>'videos']+$base)[0]===422,'unit must fit resource kind');
    $add = $base+['request_key'=>bin2hex(random_bytes(16))];
    check($post($create,$add)[0]===302 && $post($create,$add)[0]===302 && count($library->all($user,false))===1,
        'idempotent resource creation');
    $item = $library->all($user,false)[0];
    $id = $item['id'];
    check($post($create,['name'=>'  Problem   <Seti>  ']+$base)[0]===422,'same book and edition deduplicated');
    check($post($create,['edition'=>'2026']+$base)[0]===302,'second edition allowed');
    check($post($create,['kind'=>'videos','unit'=>'video','name'=>'Analiz','link'=>'https://example.org/series']+$base)[0]===302,
        'video series added');
    check($post($create,['kind'=>'tests','unit'=>'test','name'=>'Tekrar']+$base)[0]===302, 'test set added');
    check($post($create,['id'=>$id,'total_units'=>300]+$base)[0]===302 && $library->find($user,$id)['total_units']==300,
        'resource edit persists');
    $post($update,['id'=>$id, 'action'=>'progress','completed_units'=>100]);
    $post($update,['id'=>$id, 'action'=>'progress','completed_units'=>9999]);
    check((int)$library->find($user,$id)['completed_units']===100, 'quick update bounded');
    $shelf = apiRequest('/kitaplik')[2];
    check(str_contains($shelf,'100 / 300 sayfa') && str_contains($shelf,'Özel not &lt;ders&gt;'), 'shelf renders progress and escapes notes');
    $form = apiRequest('/gunluk?tur=questions&kaynak='.$id)[2];
    check(str_contains($form,'id="library-resource"') && str_contains($form,'value="'.$topic.'" selected'),
        'linked subject preselected');
    $entry = ['topic_id'=>$topic,'resource_id'=>$id,'entry_kind'=>'questions','studied_on'=>date('Y-m-d'),'question_count'=>45];
    check($post('/gunluk',$entry)[0]===302, 'log linked to book');
    $post('/gunluk',['resource_id'=>'','question_count'=>30]+$entry);
    $history = apiRequest('/gecmis?kaynak='.$id)[2];
    check(str_contains($history, '45 soru') && !str_contains($history,'30 soru') && !str_contains($history,'Özel not'),
        'history only shows linked logs, keeps notes private');
    $week = apiRequest('/haftalik')[2];
    check(str_contains($week,'75 / 100 soru · 25 kaldı') && str_contains($week,'Hedef net 32,25'), 'weekly actual counts distinct records');
    check(!str_contains(apiRequest('/haftalik?hafta='.date('Y-m-d',strtotime('-14 days')))[2],'Hedef net 32,25'),
        'current goal not applied to previous weeks');
    $post($update,['action'=>'archive','id'=>$id]);
    check(str_contains(apiRequest('/kitaplik?arsiv=1')[2],'Problem &lt;Seti&gt;') && !str_contains(apiRequest('/kitaplik')[2],'100 / 300 sayfa'),
        'archived resource outside active shelf');
    check($post('/gunluk',$entry)[0]===422 && str_contains(apiRequest('/gecmis?kaynak='.$id)[2],'45 soru'), 'archive keeps old logs but rejects new links');
    $post($update,['action'=>'restore','id'=>$id]);
    check(!$library->find($user,$id)['archived'], 'restored book');
    $post('/cikis',[]);
    $token = $login($accounts['visitor']);
    check(!str_contains(apiRequest('/bugun')[2], 'Örnek Üniversite') && !str_contains(apiRequest('/kitaplik')[2],'Özel not'), 'personal data isolated');
    check(apiRequest($create.'?id='.$id)[0]===404 && apiRequest('/gecmis?kaynak='.$id)[0]===404 && apiRequest('/gunluk?kaynak='.$id)[0]===404,
        'foreign resource cannot be viewed');
    check($post($create,['id'=>$id]+$base)[0]===404 && $post($update,['action'=>'archive','id'=>$id])[0]===404
        && $post('/gunluk',$entry)[0]===422,'foreign resource cannot be changed or linked');
    check($post($create,$base)[0]===302, 'same resource allowed for a different student');
    $post('/cikis',[]);
    $token = $login($accounts['owner']);
    $post($update,['action'=>'archive','id'=>$id]);
    check($post($update,['action'=>'delete','id'=>$id])[0]===403,'archive deletion requires confirmation');
    $post($update,['action'=>'delete','id'=>$id,'confirm'=>'yes']);
    check(!$library->find($user,$id) && str_contains(apiRequest('/gecmis')[2],'Problem &lt;Seti&gt;'), 'removed resource preserves record title');
    $post('/hedefler',['exam_year'=>'','track'=>'','target_rank'=>'','university'=>'','department'=>'',
        'targets'=>[2=>['target_net'=>'','weekly_questions'=>'']]]);
    check(!$goals->targets($user) && !$goals->profile($user), 'optional goals can be cleared');
} finally {
    foreach ($accounts as $account) {
        $db->prepare('DELETE FROM study_records WHERE user_id=?')->execute([$account['id']]);
        $db->prepare('DELETE FROM users WHERE id=?')->execute([$account['id']]);
    }
    unlink($apiCookie);
}
