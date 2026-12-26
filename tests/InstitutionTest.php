<?php
declare(strict_types=1);

use App\Core\{Auth,Database,ExamFormat};
use App\Repositories\{ExamRepository, InstitutionRepository};

if (!function_exists('apiRequest') || !is_file(dirname(__DIR__).'/config/config.php')) return;

(static function (): void {
    global $apiCookie;
    $db = Database::connection();
    $prefix = bin2hex(random_bytes(6));
    $password = bin2hex(random_bytes(12));
    $hash = Auth::hash($password);
    $users = $cookies = $schools = $tokens = [];
    $email = static fn ($name)=>"$prefix-$name@test.local";
    $get = static fn ($url)=>apiRequest($url)[2];
    $post = static fn ($url,$data)=>apiRequest($url,'POST',http_build_query($data));
    $field = static function ($html,$name) {
        if (!preg_match('/name="'.$name.'" value="([^"]+)"/',$html,$m)) throw new RuntimeException('Missing field '.$name);
        return $m[1];
    };
    $login = static function ($name,$url) use (&$cookies,$get,$post,$field,$password,$email) {
        global $apiCookie;
        $cookies[$name] ??= tempnam(sys_get_temp_dir(),'school-');
        $apiCookie = $cookies[$name];
        return $post($url, ['_csrf'=>$field($get($url),'_csrf'),'email'=>$email($name),'password'=>$password]);
    };
    $switch = static function ($name) use (&$cookies) {
        global $apiCookie;
        $apiCookie = $cookies[$name];
    };
    $panel = '/kurum/panel';
    $share = '/profil/kurum';
    $repo = new InstitutionRepository();
    try {
        foreach (['School Alpha','School Beta'] as $school) {
            $db->prepare('INSERT INTO institutions (name) VALUES (?)')->execute([$school]);
            $schools[] = (int)$db->lastInsertId();
        }
        foreach (['mentor'=>'advisor','peer'=>'advisor','other'=>'advisor','pupil'=>'student','second'=>'student','admin'=>'admin'] as $name=>$role) {
            $db->prepare('INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,?)')
                ->execute([$name,$email($name),$hash,$role]);
            $users[$name] = (int)$db->lastInsertId();
            if ($role==='advisor') {
                $db->prepare('INSERT INTO advisors (user_id,institution_id) VALUES (?,?)')
                    ->execute([$users[$name],$schools[$name==='other' ? 1 : 0]]);
            }
        }
        $apiCookie = $cookies['guest'] = tempnam(sys_get_temp_dir(),'guest-');
        check(str_contains(apiRequest($panel)[1],'Location: /kurum'),'school guest has dedicated entry');
        check($post('/kurum',[])[0]===403,'school login requires csrf');
        $example = $get('/kurum/ornek');
        check(str_contains($example,'Tüm veriler kurgusaldır') && str_contains($example,'3 / 4 öğrenci')
            && !str_contains($example,'Davet kodu oluştur') && !str_contains($example,'/kurum/ogrenci')
            && !str_contains($example,'/kurum/panel'), 'public demo uses fictional roster without real links');
        check(str_contains($get('/kurum/ornek?gun=30'),'4 / 4 öğrenci')
            && str_contains($get('/kurum/ornek?uye=1'),'81,25 net')
            && !str_contains($get('/kurum/ornek?uye=1'),'Öğrenciyi sınıftan çıkar')
            && apiRequest('/kurum/ornek?uye=9999')[0]===404 && apiRequest('/kurum/ornek','POST')[0]===405,
            'read-only demo stays inside fixed examples');
        check(str_contains($login('pupil','/kurum')[1],'Location: /kurum') && apiRequest($panel)[0]===302,
            'student credentials cannot open school session');
        check(str_contains($login('mentor','/giris')[1],'Location: /giris'),'advisor cannot enter student sign-in');
        foreach (['mentor','peer','other','admin','pupil','second'] as $name) {
            $isAdvisor = in_array($name,['mentor','peer','other'],true);
            $response = $login($name,$isAdvisor ? '/kurum' : '/giris');
            $path = $isAdvisor ? $panel : ($name==='admin' ? '/yonetim' : '/profil');
            check(str_contains($response[1],'Location: '.($path==='/profil' ? '/bugun' : $path)),"school login $name");
            $tokens[$name] = $field($get($path),'_csrf');
        }
        $switch('admin');
        check(apiRequest($panel)[0]===403 && apiRequest($share)[0]===403,'catalog admin isolated');
        $switch('mentor');
        check(apiRequest('/bugun')[0]===403 && apiRequest('/yonetim')[0]===403
            && apiRequest('/api/v1/records')[0]===403 && apiRequest('/profil/hesap')[0]===403,'advisor cannot access personal APIs');
        $mentor = $users['mentor'];
        $student = $users['pupil'];
        $csrf = ['_csrf'=>$tokens['mentor']];
        check($post($panel,['action'=>'create','name'=>'Bad'])[0]===403,'school actions require csrf');
        $create = ['action'=>'create','name'=>'12 <A>']+$csrf;
        $post($panel,$create);
        $post($panel,$create);
        $rooms = $repo->classrooms($mentor);
        $class = (int)array_key_first($rooms);
        check(count($rooms)===1 && str_contains($get($panel),'12 &lt;A&gt;'),'unique and escaped class name');
        $classFields = ['class_id'=>$class]+$csrf;
        $post($panel,['action'=>'invite']+$classFields);
        $page = $get($panel);
        if (!preg_match('/class="invite-code">([a-f0-9-]+)</',$page,$match)) throw new RuntimeException('Invite missing');
        $code = $match[1];
        check(!str_contains($get($panel),$code) && !str_contains($db->query("SELECT code_hash FROM classroom_invites WHERE classroom_id=$class")->fetchColumn(),
            str_replace('-','',$code)),'invite shown once and stored as verifier');
        $switch('pupil');
        check(apiRequest($panel)[0]===403 && str_contains($get('/profil'),$share),'student sharing settings only');
        $preview = ['action'=>'preview','_csrf'=>$tokens['pupil'],'code'=>$code];
        $join = ['action'=>'join','confirm'=>'yes','_csrf'=>$tokens['pupil']];
        check($post($share,$join+['id'=>1])[0]===422,'membership id cannot replace preview');
        $page = $post($share,$preview)[2];
        check(str_contains($page,'School Alpha') && str_contains($page,'mentor') && !str_contains($page,$code)
            && !$repo->membership($student),'preview before disclosure');
        check($post($share,['confirm'=>'no','nonce'=>$field($page,'nonce')]+$join)[0]===422
            && !$repo->membership($student),'explicit sharing consent required');
        $nonce = $field($post($share,$preview)[2],'nonce');
        $switch('second');
        $otherNonce = $field($post($share,['_csrf'=>$tokens['second']]+$preview)[2],'nonce');
        $switch('pupil');
        $add = $db->prepare("INSERT INTO study_records (user_id,entry_kind,title,question_count,studied_on,note)
            VALUES (?,'questions','PrivateHeading',?,?,'PrivateNote')");
        $add->execute([$student,841,date('Y-m-d')]);
        $exams = new ExamRepository();
        $exam = static function () use ($student,$exams) {
            [$data] = ExamFormat::validate('tyt',['name'=>'PrivateExam','taken_on'=>date('Y-m-d'),
                'sections'=>['tyt-math'=>['correct_answers'=>'30','wrong_answers'=>'5']]]);
            return $exams->save($student,null,0,$data,bin2hex(random_bytes(16)));
        };
        $exam();
        check($post($share,['nonce'=>$nonce]+$join)[0]===302 && $repo->membership($student),'consent binds student to school');
        $switch('second');
        check($post($share,['_csrf'=>$tokens['second'],'nonce'=>$otherNonce]+$join)[0]===422
            && !$repo->membership($users['second']),'concurrent preview cannot reuse consumed code');
        $member = (int)$repo->membership($student)['id'];
        $url = "/kurum/ogrenci?sinif=$class&uye=$member";
        $add->execute([$student,843,date('Y-m-d',strtotime('-1 day'))]);
        $add->execute([$student,20,date('Y-m-d')]);
        $db->prepare("INSERT INTO study_records (user_id,entry_kind,question_count,correct_answers,wrong_answers,blank_answers,studied_on)
            VALUES (?,'questions',30,21,6,3,CURDATE())")->execute([$student]);
        $db->prepare("INSERT INTO study_records (user_id,entry_kind,video_title,studied_on)
            VALUES (?,'video','PrivateVideo',CURDATE())")->execute([$student]);
        $exam();
        $switch('mentor');
        $details = $get($url);
        check(str_contains($details,'50 soru · 1 video') && str_contains($details,'%78 (27 işaretli)')
            && str_contains($details,'1 deneme') && str_contains($details,'Eksik bölüm'),'only shared dates and new records count');
        check(!str_contains($details,'Private') && !str_contains($details,$email('pupil'))
            && !str_contains($get($panel),'Private'),'no personal content in school reports');
        check(str_contains($get($panel),'1 / 1 öğrenci kayıt girdi') && str_contains($get($panel),'50 soru'),
            'class totals do not multiply across exams and questions');
        $db->prepare("UPDATE classroom_members SET joined_at=DATE_SUB(NOW(),INTERVAL 35 DAY) WHERE id=?")->execute([$member]);
        $db->prepare("UPDATE study_records SET studied_on=DATE_SUB(CURDATE(),INTERVAL 7 DAY)
            WHERE user_id=? AND question_count=843")->execute([$student]);
        $add->execute([$student,500,date('Y-m-d',strtotime('-30 days'))]);
        check(str_contains($get($url),'50 soru · 1 video') && str_contains($get($url.'&gun=30'),'893 soru · 1 video')
            && str_contains($get($panel.'?gun=30'),'893 soru'),'school date ranges include today and respect lower bound');
        $sibling = $repo->createClass($mentor,'12 B');
        check(apiRequest("/kurum/ogrenci?sinif=$sibling&uye=$member")[0]===404,'class and member must match');
        foreach (['peer','other'] as $name) {
            $switch($name);
            check(apiRequest($url)[0]===404 && apiRequest($panel.'?sinif='.$class)[0]===404,"$name cannot read roster or detail");
            $post($panel,['_csrf'=>$tokens[$name],'action'=>'remove','class_id'=>$class,'id'=>$member,'confirm'=>'yes']);
            $post($panel,['_csrf'=>$tokens[$name],'action'=>'invite','class_id'=>$class]);
            check($repo->membership($student) && !$repo->pending($mentor,$class),"$name cannot alter another class");
        }
        $switch('pupil');
        $leave = ['_csrf'=>$tokens['pupil'],'action'=>'leave','confirm'=>'yes','id'=>$member];
        check($post($share,$leave)[0]===302 && !$repo->membership($student)
            && str_contains($get('/bugun'),'PrivateNote'),'withdrawal leaves journal intact');
        $switch('mentor');
        check(apiRequest($url)[0]===404 && !str_contains($get($panel),'pupil'),'withdrawal revokes existing advisor session immediately');
        $cancel = $repo->invite($mentor,$class);
        $post($panel,['action'=>'cancel','id'=>$cancel['id']]+$classFields);
        $expired = $repo->invite($mentor,$class);
        $db->prepare('UPDATE classroom_invites SET expires_at=NOW() WHERE id=?')->execute([$expired['id']]);
        $switch('pupil');
        foreach ([$expired,$cancel] as $invalid) {
            check($post($share,['code'=>$invalid['code']]+$preview)[0]===422,'expired or cancelled invitation rejected');
        }
        $new = $repo->invite($mentor,$class);
        $nonce = $field($post($share,['code'=>$new['code']]+$preview)[2],'nonce');
        $post($share,['nonce'=>$nonce]+$join);
        $newId = (int)$repo->membership($student)['id'];
        check($newId!==$member && $post($share,$leave)[0]===422,'stale removal cannot end fresh consent');
        $switch('mentor');
        check(apiRequest($url)[0]===404 && str_contains($get($panel),'0 / 1 öğrenci kayıt girdi'),'rejoining never exposes old data');
        $post($panel,['action'=>'remove','confirm'=>'yes','id'=>$newId]+$classFields);
        check(!$repo->membership($student),'advisor can end sharing');
        $signout = $post('/cikis',$csrf);
        check(str_contains($signout[1],'Location: /kurum') && apiRequest($panel)[0]===302,'advisor sign out');
        $login('mentor','/kurum');
        $db->prepare('UPDATE advisors SET active=0 WHERE user_id=?')->execute([$mentor]);
        check(apiRequest($panel)[0]===302 && str_contains($login('mentor','/kurum')[1],'Location: /kurum'),'suspended advisor cannot use existing or new sessions');
    } finally {
        foreach ($users as $id) {
            $db->prepare('DELETE FROM study_records WHERE user_id=?')->execute([$id]);
            $db->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
        }
        foreach ($schools as $id) $db->prepare('DELETE FROM institutions WHERE id=?')->execute([$id]);
        foreach ($cookies as $cookie) if (is_file($cookie)) unlink($cookie);
    }
})();
