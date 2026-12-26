<?php
declare(strict_types=1);

use App\Core\{Database, ExamFormat, Mistake, QuestionImage};
use App\Repositories\{ExamRepository, MistakeRepository, TopicRepository};

check(Mistake::matches('tyt-math','TYT · Matematik · Problemler')
    && Mistake::matches('tyt-science','TYT · Fizik · Hareket')
    && Mistake::matches('ayt-lit','AYT · Tarih-1 · Tarih')
    && !Mistake::matches('tyt-math','AYT · Matematik · Fonksiyonlar'),'section and exam match catalogue');
if (!function_exists('apiRequest') || !is_file(dirname(__DIR__).'/config/config.php')) return;
$db = Database::connection();
$mistakes = new MistakeRepository();
$exams = new ExamRepository();
$apiCookie = tempnam(__DIR__,'cookie-');
$upload = tempnam(sys_get_temp_dir(),'yks-');
$people = [];
try {
    foreach (['owner','visitor'] as $name) {
        $email = 'book-'.bin2hex(random_bytes(6)).'@test.local';
        $db->prepare("INSERT INTO users(full_name,email,password_hash,role,student_type) VALUES (?,?,?,'student','graduate')")
            ->execute([$name,$email,password_hash('Password123',PASSWORD_DEFAULT)]);
        $people[$name] = [(int)$db->lastInsertId(),$email];
    }
    [$owner,$email] = $people['owner'];
    [$other] = $people['visitor'];
    $signin = static function ($email) {
        preg_match('/name="_csrf" value="([^"]+)"/',apiRequest('/giris')[2],$m);
        apiRequest('/giris','POST',http_build_query(['email'=>$email,'password'=>'Password123','_csrf'=>$m[1]]));
        preg_match('/name="csrf-token" content="([^"]+)"/',apiRequest('/bugun')[2],$m);
        return $m[1];
    };
    $book = '/yanlislar';
    $add = '/yanlislar/yeni';
    $edit = '/yanlislar/duzenle';
    $retry = '/yanlislar/cozum';
    $delete = '/yanlislar/sil';
    $photo = '/yanlislar/gorsel?id=';
    $detail = '/yanlislar/detay?id=';
    check(apiRequest($book)[0]===302 && apiRequest($photo.'1')[0]===302,'private notebook requires login');
    $token = $signin($email);
    $send = static function ($route,$fields) use (&$token) {
        $fields += ['_csrf'=>$token,'request_key'=>bin2hex(random_bytes(16))];
        return apiRequest($route,'POST',isset($fields['photo']) ? $fields : http_build_query($fields));
    };
    check(str_contains(apiRequest($book)[2],'İlk soruyu ekle'),'empty notebook');
    [$data] = ExamFormat::validate('tyt',['name'=>'Deneme 12','taken_on'=>date('Y-m-d'),
        'sections'=>['tyt-math'=>['correct_answers'=>'25','wrong_answers'=>'10']]]);
    $ownExam = $exams->save($owner,null,0,$data,bin2hex(random_bytes(16)));
    $foreignExam = $exams->save($other,null,0,$data,bin2hex(random_bytes(16)));
    $source = $ownExam.':tyt-math';
    $topic = (int)$db->query("SELECT id FROM topics WHERE subject_id=2 AND name='Problemler'")->fetchColumn();
    $base = ['topic_id'=>(string)$topic,'source'=>$source,'question'=>'Test <12>','reason'=>'attention',
        'original_result'=>'wrong','note'=>'<cevap>','review_on'=>date('Y-m-d')];
    $html = apiRequest($add.'?kaynak='.$source)[2];
    check(str_contains($html,'data-section="tyt-math" selected') && str_contains($html,'multipart/form-data')
        && str_contains(apiRequest('/denemeler/sonuc?id='.$ownExam)[2],$add.'?kaynak='.$source),'exam section preselected from detail');
    check($send($add,['_csrf'=>'bad']+$base)[0]===403,'notebook csrf');
    foreach ([
        'unknown topic'=>['topic_id'=>'999999999'], 'ambiguous topic'=>['custom_topic'=>'Başka'],
        'invalid exam'=>['source'=>$foreignExam.':tyt-math'], 'invalid section'=>['source'=>$ownExam.':tyt-tr'],
        'invalid reason'=>['reason'=>'fake'], 'missing explanation'=>['reason'=>'other','note'=>'  '],
        'invalid result'=>['original_result'=>'right'], 'empty question'=>['question'=>' '],
        'bad date'=>['review_on'=>'2099-02-29'],'past date'=>['review_on'=>'2020-02-02'],
        'malformed name'=>['question'=>['x']], 'long note'=>['note'=>str_repeat('ş',1001)]
    ] as $case=>$override) {
        check($send($add,$override+$base)[0]===422,'notebook rejects '.$case);
    }
    check(apiRequest($add.'?kaynak='.$foreignExam.':tyt-math')[0]===404 && apiRequest($book.'?deneme='.$foreignExam)[0]===404,
        'foreign exam not exposed in filter or form');
    $file = static function (string $bytes) use ($upload): CURLFile {
        file_put_contents($upload,$bytes);
        return new CURLFile($upload,'image/png','test.png');
    };
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
    foreach (['spoofed mime'=>'<svg>fake</svg>', 'truncated'=>substr($png,0,28),
        'oversize'=>$png.str_repeat('0',QuestionImage::MAX_BYTES),'pixel limit'=>substr_replace($png,pack('NN',5000,5000),16,8)] as $case=>$bytes) {
        check($send($add,['photo'=>$file($bytes)]+$base)[0]===422,'image rejected '.$case);
    }
    check($mistakes->counts($owner)['total']===0,'no incomplete writes');
    $request = ['photo'=>$file($png.'PRIVATE_METADATA'),'request_key'=>bin2hex(random_bytes(16))]+$base;
    check($send($add,$request)[0]===302 && $send($add,$request)[0]===302 && $mistakes->counts($owner)['total']===1,'multipart save is idempotent');
    $first = $mistakes->listing($owner,'due','attention',$topic,$ownExam,1)[0] ?? null;
    if (!$first) throw new RuntimeException('Expected uploaded question. Enable PHP GD and fileinfo.');
    $id = (int)$first['id'];
    [$status,$headers,$body] = apiRequest($photo.$id);
    check($status===200 && str_contains($headers,'image/jpeg') && str_contains($headers,'private, no-store')
        && str_contains($headers,'nosniff') && getimagesizefromstring($body)[2]===IMAGETYPE_JPEG && !str_contains($body,'PRIVATE_METADATA'),
        'served only re-encoded jpeg without metadata');
    $page = apiRequest($detail.$id)[2];
    check(str_contains($page,'Test &lt;12&gt;') && str_contains($page,'&lt;cevap&gt;') && str_contains($page,$photo.$id)
        && str_contains($page,'/denemeler/sonuc?id='.$ownExam),'detail links back and escapes student input');
    check(str_contains(apiRequest('/bugun')[2],'yanlislar?durum=due') && str_contains(apiRequest($book.'?durum=due')[2],'Test &lt;12&gt;')
        && !str_contains(apiRequest($book.'?neden=time')[2],'Test &lt;12&gt;'),'due today and filter by cause');
    $replay = ['id'=>$id,'revision'=>1,'result'=>'blank','note'=>'İlk tekrar','review_on'=>date('Y-m-d',strtotime('+1 day')),
        'request_key'=>bin2hex(random_bytes(16))];
    check($send($retry,['result'=>'bogus']+$replay)[0]===422 && $send($retry,['review_on'=>'2020-01-01']+$replay)[0]===422,'invalid retry blocked');
    check($send($retry,$replay)[0]===302 && $send($retry,$replay)[0]===302 && count($mistakes->find($owner,$id)['history'])===1,
        'retry replay appends only once');
    check(!$mistakes->counts($owner)['due'] && !str_contains(apiRequest('/bugun')[2],'yanlislar?durum=due'),'next review removed from due');
    check($send($retry,['request_key'=>bin2hex(random_bytes(16))]+$replay)[0]===422,'stale retry cannot overwrite newer result');
    check($send($retry,['id'=>$id,'revision'=>2,'result'=>'right','note'=>'Şimdi doğru'])[0]===302,'second solution saved');
    $saved = $mistakes->find($owner,$id);
    check($saved['original_result']==='wrong' && $saved['last_result']==='right' && $saved['review_on']===null
        && array_column($saved['history'],'result')===['right','blank'] && $saved['history'][1]['note']==='İlk tekrar'
        && $saved['history'][0]['scheduled_for']===$replay['review_on'] && $mistakes->counts($owner)['solved']===1,'immutable attempt history');
    check(str_contains(apiRequest($book.'?durum=solved')[2],'Test &lt;12&gt;') && !str_contains(apiRequest($book.'?durum=open')[2],'Test &lt;12&gt;'),'solved and unresolved filters');
    $change = ['id'=>$id,'revision'=>3,'question'=>'Yeni başlık']+$base;
    check($send($edit,['revision'=>1]+$change)[0]===422 && $send($edit,$change)[0]===302
        && $mistakes->photo($owner,$id)===$body && count($mistakes->find($owner,$id)['history'])===2,'edit retains image and history');
    $exams->delete($owner,$ownExam,1);
    $detached = $mistakes->find($owner,$id);
    check($detached['exam_id']===null && str_contains($detached['source_label'],'Deneme 12') && str_contains(apiRequest($detail.$id)[2],'Deneme silindi'),
        'exam removal keeps question and original attribution');
    $remove = ['id'=>$id,'revision'=>4,'confirm'=>'yes'];
    check($send($delete,['confirm'=>'no']+$remove)[0]===403 && $send($delete,['_csrf'=>'bad']+$remove)[0]===403,'deletion confirmation and csrf');
    check($send($add,['topic_id'=>'','source'=>'','custom_topic'=>'Yaş problemleri','original_result'=>'blank','review_on'=>'']+$base)[0]===302
        && str_contains(apiRequest($book)[2],'Yaş problemleri'),'custom topic and optional image');
    $customKey = array_key_first($mistakes->ownTopics($owner));
    check($customKey && str_contains(apiRequest($book.'?konu='.$customKey)[2],'Yaş problemleri')
        && !str_contains(apiRequest($book.'?konu='.$customKey)[2],'Yeni başlık')
        && str_contains(apiRequest($add.'?konu='.$customKey)[2],'value="Yaş problemleri"'),'custom topic can be filtered and reused');
    $ownerCookie=$apiCookie;
    $apiCookie = tempnam(__DIR__,'cookie-');
    $ownerToken=$token;
    $token=$signin($people['visitor'][1]);
    check(apiRequest($photo.$id)[0]===404 && apiRequest($detail.$id)[0]===404 && apiRequest($edit.'?id='.$id)[0]===404
        && !str_contains(apiRequest($book)[2],'Yeni başlık') && !$mistakes->photo($other,$id),'another student cannot read photo, detail or edit');
    check($send($edit,$remove+$base)[0]===404 && $send($retry,$remove+$replay)[0]===404 && $send($delete,$remove)[0]===404
        && $mistakes->photo($owner,$id)===$body,'another student cannot change, solve or delete');
    unlink($apiCookie);
    $apiCookie=$ownerCookie;
    $token=$ownerToken;
    check($send($edit,['source'=>'archived','remove_photo'=>'yes']+$remove+$base)[0]===302 && apiRequest($photo.$id)[0]===404,
        'owner can remove just the photo');
    check($send($edit,['source'=>'archived','revision'=>5,'photo'=>$file($png)]+$remove+$base)[0]===302
        && apiRequest($photo.$id)[0]===200,'owner can replace photo');
    $jpeg = $mistakes->photo($owner,$id);
    check($send($edit,['source'=>'archived','revision'=>6,'photo'=>$file($jpeg)]+$remove+$base)[0]===302
        && str_starts_with($mistakes->photo($owner,$id),"\xff\xd8"),'actual JPEG recognized despite client mime');
    $send($delete,$remove);
    check((bool)$mistakes->find($owner,$id),'stale delete cannot remove updated entry');
    check($send($delete,['revision'=>7]+$remove)[0]===302 && !$mistakes->find($owner,$id)
        && !$db->query('SELECT COUNT(*) FROM mistake_images WHERE mistake_id='.$id)->fetchColumn()
        && !$db->query('SELECT COUNT(*) FROM mistake_attempts WHERE mistake_id='.$id)->fetchColumn(),'delete cascades through photos and attempts');
} finally {
    foreach ($people as [$person]) $db->prepare('DELETE FROM users WHERE id=?')->execute([$person]);
    foreach (array_unique([$apiCookie,$ownerCookie ?? $apiCookie,$upload]) as $path) if (is_file($path)) unlink($path);
}
