<?php
declare(strict_types=1);

use App\Core\{Auth,Database,ExamFormat,Mistake};
use App\Repositories\{ExamRepository,TopicRepository};

if (!function_exists('apiRequest') || !is_file(dirname(__DIR__).'/config/config.php')) return;
$db=Database::connection();
$accounts=[];
$jar=[];
$account='/profil/hesap';
$reset='/parola-yenile';
$journal='/api/v1/records';
$csrfOf = static function ($url) {
    preg_match('/name="csrf-token" content="([^"]+)"/',apiRequest($url)[2],$matches);
    return $matches[1] ?? '';
};
$post = static fn ($path,$fields)=>apiRequest($path,'POST',http_build_query($fields));
$login = static function ($mail,$password) use ($csrfOf,$post) {
    $post('/giris',['email'=>$mail,'password'=>$password,'_csrf'=>$csrfOf('/giris')]);
    return $csrfOf('/bugun');
};
$issueCode = static function ($data) use ($post,$account) {
    [$status,$headers,$page]=$post($account,['action'=>'issue']+$data);
    preg_match('/<code>([A-F0-9-]+)<\/code>/',$page,$matches);
    check($status===200 && str_contains($headers,'no-store') && strlen($matches[1] ?? '')===39,'one-time recovery code delivered privately');
    return $matches[1] ?? '';
};
try {
    foreach (['main','second'] as $name) {
        $mail='s6-'.bin2hex(random_bytes(6)).'@test.local';
        $db->prepare("INSERT INTO users(full_name,email,password_hash,role,student_type) VALUES (?,?,?,'student','graduate')")
            ->execute([$name,$mail,Auth::hash('Password123')]);
        $accounts[$name]=[(int)$db->lastInsertId(),$mail];
    }
    [$uid,$mail]=$accounts['main'];
    [$other,$otherMail]=$accounts['second'];
    $apiCookie=$jar[]=tempnam(__DIR__,'cookie-');
    check(apiRequest($journal)[0]===401 && apiRequest($account)[0]===302,'private account and mobile records');
    $csrf=$login($mail,'Password123');
    $ownerFields=['_csrf'=>$csrf,'current_password'=>'Password123'];
    check($post($account,['action'=>'issue','_csrf'=>'invalid']+$ownerFields)[0]===403,'account csrf guard');
    check($post($account,['action'=>'export','current_password'=>'no']+$ownerFields)[0]===422,'download requires current password');
    $firstCode=$issueCode($ownerFields);
    $code=$issueCode($ownerFields);
    check($code!==$firstCode && !str_contains(apiRequest($account)[2],$code),'new code replaces the old one and is not rendered again');
    $savedHash=$db->query("SELECT recovery_hash FROM users WHERE id=$uid")->fetchColumn();
    check($savedHash!==$code && password_verify(str_replace('-','',$code),$savedHash),'only recovery verifier persisted');
    $apiCookie=$jar[]=tempnam(__DIR__,'cookie-');
    $resetToken=$csrfOf($reset);
    $resetFields=['_csrf'=>$resetToken,'email'=>$mail,'code'=>$code,'password'=>'NewPassword123','repeat_password'=>'NewPassword123'];
    check($post($reset,['_csrf'=>'bad']+$resetFields)[0]===403 && $post($reset,['code'=>$firstCode]+$resetFields)[0]===422,'reset CSRF and revoked code');
    check($post($reset,['repeat_password'=>'different']+$resetFields)[0]===422,'password confirmation');
    $db->exec("UPDATE users SET recovery_expires=CURDATE()-INTERVAL 1 DAY WHERE id=$uid");
    check($post($reset,$resetFields)[0]===422,'expired code rejected');
    $db->exec("UPDATE users SET recovery_expires=CURDATE()+INTERVAL 1 DAY WHERE id=$uid");
    check($post($reset,['email'=>$otherMail]+$resetFields)[0]===422,'code cannot reset another student');
    check($post($reset,$resetFields)[0]===302 && apiRequest($journal)[0]===401,'reset does not automatically sign in');
    check($post($reset,['_csrf'=>$csrfOf($reset)]+$resetFields)[0]===422,'consumed code refused');
    $apiCookie=$jar[0];
    check(apiRequest($journal)[0]===401,'recovery invalidated prior browser session');
    $csrf=$login($mail,'NewPassword123');
    $ownerFields=['_csrf'=>$csrf,'current_password'=>'NewPassword123'];
    $getJson = static fn ($path)=>json_decode(apiRequest($path)[2],true,512,JSON_THROW_ON_ERROR)['data'];
    $session=$getJson('/api/v1/session');
    check($session['user_id']===$uid && $session['csrf']===$csrf && $session['version']===1,'v1 session is scoped to signed in student');
    $headers=['Content-Type: application/json','X-CSRF-Token: '.$csrf];
    $key = static fn ()=>bin2hex(random_bytes(16));
    $send = static fn ($path,$method,$body)=>apiRequest($path,$method,json_encode($body),$headers);
    $topic=(int)$db->query("SELECT id FROM topics WHERE subject_id=2 AND name='Problemler'")->fetchColumn();
    $set=['request_key'=>$key(),'entry_kind'=>'questions','topic_id'=>$topic,'studied_on'=>date('Y-m-d'),'question_count'=>30,'note'=>'Özel kayıt'];
    check(apiRequest($journal,'POST','{}',['Content-Type: application/json'])[0]===403
        && apiRequest($journal,'POST','{}',['X-CSRF-Token: '.$csrf])[0]===415
        && apiRequest($journal,'POST','{',$headers)[0]===400,'journal csrf, content type and invalid JSON');
    check($send($journal,'POST',['user_id'=>$other]+$set)[0]===422 && $send($journal,'POST',['question_count'=>'1']+$set)[0]===422
        && $send($journal,'POST',['wrong_answers'=>2]+$set)[0]===422,'journal owner and integer validation and incomplete answers');
    [$status,,$body]=$send($journal,'POST',$set);
    $rid=json_decode($body,true)['data']['id'] ?? 0;
    check($status===200 && $rid && $send($journal,'POST',array_reverse($set,true))[2]===$body && count($getJson($journal)['items'])===1,
        'offline retry creates one record and preserves response');
    check($send($journal,'POST',['question_count'=>15]+$set)[0]===409,'same request key cannot change payload');
    $url=$journal.'/'.$rid;
    $update=['request_key'=>$key(),'revision'=>1,'question_count'=>25]+$set;
    check($send($url,'PUT',$update)[0]===200 && $send($url,'PUT',$update)[0]===200 && $getJson($url)['revision']===2,
        'replayed edit does not increment twice');
    check($send($url,'PUT',['request_key'=>$key()]+$update)[0]===409
        && $send($url,'DELETE',['request_key'=>$key(),'revision'=>1])[0]===409,'stale version blocked on edit and delete');
    check($post('/gunluk',['id'=>$rid,'_csrf'=>$csrf,'request_key'=>$key()]+$update)[0]===422
        && $getJson($url)['question_count']===25,'stale web form cannot overwrite mobile edit');
    $newForm=apiRequest('/gunluk?tur=questions')[2];
    check(str_contains($newForm,'data-recent-topic="'.$topic.'"') && str_contains($newForm,'data-amount="30"')
        && str_contains($newForm,'inputmode="numeric"'),'fast capture shortcuts');
    $add=$db->prepare("INSERT INTO study_records (user_id,entry_kind,title,studied_on) VALUES (?,'topic',?,CURDATE())");
    for ($i=0;$i<20;$i++) $add->execute([$uid,'Kayıt '.$i]);
    $add->execute([$other,'Diğer hesap']);
    $otherId=(int)$db->lastInsertId();
    $page=$getJson($journal);
    $tail=$getJson($journal.'?before='.$page['before']);
    check(count($page['items'])===20 && count($tail['items'])===1 && $tail['items'][0]['id']===$rid
        && !$tail['before'] && apiRequest($journal.'?before=0')[0]===400,'strict cursor pagination without duplicates');
    check(apiRequest($journal.'/'.$otherId)[0]===404 && $send($journal.'/'.$otherId,'PUT',['request_key'=>$key()]+$update)[0]===404
        && $send($journal.'/'.$otherId,'DELETE',['request_key'=>$key(),'revision'=>1])[0]===404,'v1 journal denies cross account access');
    $labels=(new TopicRepository())->labels();
    $missing=[];
    foreach (ExamFormat::formats() as $group=>$formats) {
        if (!str_ends_with($group,'branş')) continue;
        foreach ($formats as $branch=>$name) {
            if (!array_filter($labels,static fn ($label)=>Mistake::matches($branch,$label))) $missing[]=$name;
        }
    }
    check(!$missing,'catalogue has topics for each supported branch');
    check(!$db->query('SELECT subject_id FROM topics GROUP BY subject_id,name HAVING COUNT(*)>1')->fetchColumn()
        && !$db->query('SELECT exam_type FROM subjects GROUP BY exam_type,name HAVING COUNT(*)>1')->fetchColumn(),'no duplicate subject or topic in fresh catalogue');
    $db->prepare("INSERT INTO study_plans (user_id,topic_id,plan_date,target_minutes) VALUES (?,?,CURDATE(),25)")->execute([$uid,$topic]);
    $db->prepare("INSERT INTO student_topic_progress (user_id,topic_id,status) VALUES (?,?,'done')")->execute([$uid,$topic]);
    [$examData] = ExamFormat::validate('tyt',['name'=>'Deneme','taken_on'=>date('Y-m-d'),
        'sections'=>['tyt-tr'=>['correct_answers'=>'15','wrong_answers'=>'2']]]);
    $examId=(new ExamRepository())->save($uid,null,0,$examData,$key());
    $db->prepare("INSERT INTO mistakes (user_id,topic_label,question,original_result,reason,note,exam_id)
        VALUES (?,'Türkçe','Soru','wrong','time','Özel not',?)")->execute([$uid,$examId]);
    $mid=(int)$db->lastInsertId();
    $db->prepare("INSERT INTO mistake_attempts (mistake_id,result,note) VALUES (?,'right','tekrar')")->execute([$mid]);
    $db->prepare("INSERT INTO mistake_images (mistake_id,jpeg) VALUES (?,?)")->execute([$mid,"jpeg\0bytes"]);
    $code=$issueCode($ownerFields);
    [$status,$head,$body]=$post($account,['action'=>'export','user_id'=>$other]+$ownerFields);
    $file=json_decode($body,true);
    check($status===200 && str_contains($head,'attachment;') && str_contains($head,'no-store') && $file['profile']['id']===$uid
        && count($file['study_records'])===21 && count($file['practice_exam_sections'])===4 && count($file['mistake_attempts'])===1
        && base64_decode($file['mistake_images'][0]['jpeg_base64'])==="jpeg\0bytes",'complete private export including photo and nested records');
    check(!str_contains($body,'Diğer hesap') && !str_contains($body,'password_hash') && !str_contains($body,'recovery_')
        && !str_contains($body,$code) && !str_contains($body,$csrf) && !str_contains($body,$set['request_key']),'no private credentials or other account in export');
    $remove=['request_key'=>$key(),'revision'=>2];
    check($send($url,'DELETE',$remove)[0]===200 && $send($url,'DELETE',$remove)[0]===200 && apiRequest($url)[0]===404,'delete replay after removal');
    $delete=['action'=>'delete','confirm'=>'HESABIMI SİL','user_id'=>$other]+$ownerFields;
    check($post($account,['confirm'=>'']+$delete)[0]===422 && $post($account,['current_password'=>'wrong']+$delete)[0]===422
        && $post($account,['_csrf'=>'wrong']+$delete)[0]===403,'deletion requires explicit confirmation, current password and valid CSRF');
    $apiCookie=$jar[]=tempnam(__DIR__,'cookie-');
    $login($mail,'NewPassword123');
    $apiCookie=$jar[0];
    check($post($account,$delete)[0]===302 && apiRequest($account)[0]===302,'confirmed deletion ends current session');
    $apiCookie=end($jar);
    check(apiRequest($journal)[0]===401,'deletion ends all remaining sessions');
    check(!$db->query("SELECT id FROM users WHERE id=$uid")->fetchColumn() && !$db->query("SELECT mistake_id FROM mistake_images WHERE mistake_id=$mid")->fetchColumn()
        && !$db->query("SELECT exam_id FROM practice_exam_sections WHERE exam_id=$examId")->fetchColumn()
        && !$db->query("SELECT user_id FROM study_records WHERE user_id=$uid")->fetchColumn()
        && $db->query("SELECT user_id FROM study_records WHERE id=$otherId")->fetchColumn()===$other,'delete removes linked data and keeps other account');
} finally {
    foreach ($accounts as [$id,$address]) {
        foreach (['study_records','study_plans','student_topic_progress'] as $table) {
            $db->prepare("DELETE FROM $table WHERE user_id=?")->execute([$id]);
        }
        $db->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
        $db->prepare('DELETE FROM login_attempts WHERE email IN (?,?)')->execute(['profile:'.$id,'recover:'.hash('sha256',$address)]);
    }
    foreach ($jar as $cookie) unlink($cookie);
}
