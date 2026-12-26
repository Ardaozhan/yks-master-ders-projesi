<?php
declare(strict_types=1);

use App\Core\{Database,ExamFormat,GrowthReport};
use App\Repositories\{ExamRepository,GrowthRepository};

$range = GrowthReport::periods(new DateTimeImmutable('2024-03-01'),7);
check($range===['start'=>'2024-02-24','end'=>'2024-03-01','previousStart'=>'2024-02-17','previousEnd'=>'2024-02-23'],
    'growth periods include leap day and never overlap');
check(GrowthReport::periods(new DateTimeImmutable('2026-01-01'),30)['previousStart']==='2025-11-03','thirty day year boundary');
check(GrowthReport::percent(0,0)==='—' && GrowthReport::percent(0,4)==='%0' && GrowthReport::percent(10,10)==='%100'
    && GrowthReport::percent(21,27)==='%77,8','zero denominator and weighted percentages');
if (!function_exists('apiRequest') || !is_file(dirname(__DIR__).'/config/config.php')) return;
$db = Database::connection();
$apiCookie = tempnam(__DIR__,'cookie-');
$usersGrowth = [];
$growth = new GrowthRepository();
$day = static fn (int $offset) => (new DateTimeImmutable('today'))->modify("-$offset days")->format('Y-m-d');
$weekRange = GrowthReport::periods(new DateTimeImmutable('today'),7);
try {
    foreach (['mine','other'] as $name) {
        $mail = 'growth-'.bin2hex(random_bytes(6)).'@test.local';
        $db->prepare("INSERT INTO users(full_name,email,password_hash,role,student_type) VALUES (?,?,?,'student','graduate')")
            ->execute([$name,$mail,password_hash('Password123',PASSWORD_DEFAULT)]);
        $usersGrowth[$name] = [(int)$db->lastInsertId(),$mail];
    }
    [$user,$mail] = $usersGrowth['mine'];
    [$foreign] = $usersGrowth['other'];
    check(apiRequest('/gelisim')[0]===302,'growth requires authentication');
    preg_match('/name="_csrf" value="([^"]+)"/',apiRequest('/giris')[2],$m);
    apiRequest('/giris','POST',http_build_query(['email'=>$mail,'password'=>'Password123','_csrf'=>$m[1]]));
    [$status,,$emptyPage] = apiRequest('/gelisim');
    check($status===200 && str_contains($emptyPage,'Bu dönem için henüz kayıt yok') && !str_contains($emptyPage,'%0'),'no fabricated performance on empty account');
    preg_match('/name="csrf-token" content="([^"]+)"/',$emptyPage,$m);
    $csrf = $m[1];
    $act = static fn ($fields) => apiRequest('/gelisim/oneri','POST',http_build_query($fields+['_csrf'=>$csrf,'gun'=>'7']));
    $topics = $db->query('SELECT id FROM topics WHERE subject_id=2 ORDER BY id LIMIT 4')->fetchAll(PDO::FETCH_COLUMN);
    [$a,$b,$c,$d] = $topics;
    $addRecord = static function ($owner,$kind,$ago,$topic,$title,$size=null,$results=[null,null,null]) use ($db,$day) {
        $db->prepare('INSERT INTO study_records (user_id,entry_kind,studied_on,topic_id,title,video_title,
            question_count,correct_answers,wrong_answers,blank_answers) VALUES (?,?,?,?,?,?,?,?,?,?)')
            ->execute([$owner,$kind,$day($ago),$topic,$topic ? null : $title,$kind==='video' ? $title : null,$size,...$results]);
        return (int)$db->lastInsertId();
    };
    $addRecord($user,'questions',6,$a,'',10,[0,0,10]);
    $zero = apiRequest('/gelisim')[2];
    check(str_contains($zero,'<dt>Yanıtlama</dt><dd>%0') && str_contains($zero,'<dt>Doğruluk</dt><dd>—'),'all blank distribution shows no accuracy');
    $addRecord($user,'questions',0,$a,'',30,[21,6,3]);
    $addRecord($user,'questions',1,null,'Özel sorular',20);
    $addRecord($user,'questions',7,$a,'',12);
    $addRecord($user,'questions',13,$a,'',10);
    $addRecord($user,'questions',14,$a,'',200);
    $addRecord($user,'questions',29,$a,'',3);
    $addRecord($user,'questions',30,$a,'',1000);
    $addRecord($user,'topic',2,$a,'');
    $addRecord($user,'time',0,null,'Saat');
    $addRecord($user,'video',2,null,'Konusuz');
    $addRecord($user,'video',5,$a,'Önceki ders');
    $latestA = $addRecord($user,'video',4,$a,'Ders A');
    $addRecord($user,'video',1,$b,'Ders B');
    $addRecord($user,'questions',1,$b,'',5);
    $addRecord($user,'questions',3,$c,'',5);
    $candidate = $addRecord($user,'video',2,$c,'Ders <C>');
    $outside = $addRecord($user,'video',20,$d,'Ay dersi');
    $addRecord($foreign,'questions',0,$c,'',111);
    $otherVideo = $addRecord($foreign,'video',2,$c,'Başkasının dersi');
    $addReview = static function ($owner,$ago,$name) use ($db,$day) {
        $db->prepare("INSERT INTO mistakes (user_id,topic_label,question,original_result,reason,note,review_on)
            VALUES (?,'Konu',?,'wrong','time','',?)")->execute([$owner,$name,$day($ago)]);
        return (int)$db->lastInsertId();
    };
    $old = $addReview($user,60,'Geciken <soru>');
    $addReview($user,0,'Bugün tekrar');
    $foreignReview = $addReview($foreign,1,'Özel tekrar');
    $stats = $growth->report($user,$weekRange);
    check($stats['current']['questions']===70 && $stats['previous']['questions']===22 && $stats['current']['topic']===1
        && count($stats['daily'])===7 && $stats['daily'][$day(0)]['questions']===30,'growth adjacent windows and daily totals');
    check($stats['subjects'][2]['questions']===50 && $stats['subjects'][0]['questions']===20 && $stats['current']['detailed']===40
        && $stats['current']['blank']===13,'unassigned records separate and unknown answers excluded');
    check($stats['videos'][$a]['id']==$latestA && count($stats['videos'])===3 && $stats['unlinked']===1
        && $stats['videos'][$a]['practice']['question_count']==30 && $stats['videos'][$b]['practice']!==null,'latest video, same-day ambiguity and missing topic');
    check(array_keys($stats['suggestions']['active'])===['review-'.$old,'video-'.$candidate],'only truly overdue and unmatched sources are suggested');
    $month = $growth->report($user,GrowthReport::periods(new DateTimeImmutable('today'),30));
    check($month['current']['questions']===295 && $month['previous']['questions']===1000
        && isset($month['suggestions']['active']['video-'.$outside]),'30 days include oldest eligible source');
    $repo = new ExamRepository();
    $branch = static function ($owner,$ago,$correct,$length) use ($repo,$day) {
        [$entry] = ExamFormat::validate('tyt-math',['name'=>'Branş '.$correct,'question_count'=>(string)$length,
            'taken_on'=>$day($ago),'sections'=>['tyt-math'=>['correct_answers'=>(string)$correct,'wrong_answers'=>'1']]]);
        return $repo->save($owner,null,0,$entry,bin2hex(random_bytes(16)));
    };
    $branch($user,8,1,20);
    $first = $branch($user,6,8,20);
    $last = $branch($user,1,11,20);
    $branch($user,0,8,10);
    $branch($foreign,0,19,20);
    [$entry] = ExamFormat::validate('tyt',['name'=>'Kısmi','taken_on'=>$day(1),
        'sections'=>['tyt-tr'=>['correct_answers'=>'20','wrong_answers'=>'5']]]);
    $repo->save($user,null,0,$entry,bin2hex(random_bytes(16)));
    [$status,,$page] = apiRequest('/gelisim?gun=7');
    check($status===200 && str_contains($page,'%67,5') && str_contains($page,'%77,8') && str_contains($page,'30 sorunun doğru')
        && str_contains($page,'/bugun?tarih='.$day(6)) && str_contains($page,'tur=questions&amp;ders=2'),'coverage, rates and source links');
    check(str_contains($page,'+3,00 net fark') && str_contains($page,'/denemeler/sonuc?id='.$first)
        && str_contains($page,'/denemeler/sonuc?id='.$last) && str_contains($page,'3 bölüm eksik')
        && str_contains($page,'iki tam sonuç gerekiyor') && !str_contains($page,'Branş 19'),'comparable trend, missing sections and sample size');
    check(str_contains($page,'Ders &lt;C&gt;') && str_contains($page,'Geciken &lt;soru&gt;') && str_contains($page,'Aynı gün, sıra bilinmiyor')
        && !str_contains($page,'Başkasının dersi') && !str_contains($page,'Özel tekrar') && !str_contains($page,'Bugün tekrar'),'escaped evidence with student isolation');
    check(str_contains(apiRequest('/gelisim?gun=30')[2],'Ay dersi') && !str_contains(apiRequest('/gelisim?gun[]=30')[2],'Ay dersi'),
        'period selector and malformed query fallback');
    check(str_contains($page,'Doğruluğu karşılaştırmak için iki dönemde de'),'unknown previous distribution is not zero accuracy');
    $addRecord($user,'questions',8,$a,'',10,[4,4,2]);
    $comparison = apiRequest('/gelisim')[2];
    check(str_contains($comparison,'Yanıtlama <strong>%80 → %67,5') && str_contains($comparison,'Doğruluk <strong>%50 → %77,8')
        && str_contains($comparison,'Önceki dönemde 32 sorudan 10'),'weighted performance comparison with explicit previous coverage');
    $slice = apiRequest('/gecmis?tur=questions&serbest=1&baslangic='.$day(6).'&bitis='.$day(0))[2];
    check(str_contains($slice,'Özel sorular') && !str_contains($slice,'Ders A') && !str_contains($slice,'30 soru</strong>'),'drilldown filters activity type and subject');
    $pref = ['suggestion'=>'video-'.$candidate,'version'=>$c.'-'.$day(2),'decision'=>'tomorrow'];
    check($act(['_csrf'=>'wrong']+$pref)[0]===403 && $act(['decision'=>'bad']+$pref)[0]===422
        && $act(['version'=>'stale']+$pref)[0]===422,'suggestion CSRF, invalid choice and stale version');
    check($act(['suggestion'=>'review-'.$foreignReview,'version'=>'1']+$pref)[0]===422
        && $act(['suggestion'=>'video-'.$otherVideo]+$pref)[0]===422,'cannot suppress someone else’s sources');
    [$status,$headers] = $act(['gun'=>'30']+$pref);
    check($status===302 && str_contains($headers,'/gelisim?gun=30#oneriler')
        && isset($growth->report($user,$weekRange)['suggestions']['hidden']['video-'.$candidate]),'snooze persists across windows and preserves selected period');
    $tomorrow = GrowthReport::periods(new DateTimeImmutable('tomorrow'),7);
    check(isset($growth->report($user,$tomorrow)['suggestions']['active']['video-'.$candidate]),'snooze expires next local day');
    $review = ['suggestion'=>'review-'.$old,'version'=>'1','decision'=>'dismiss'];
    check($act($review)[0]===302 && count($growth->report($user,$weekRange)['suggestions']['hidden'])===2
        && str_contains(apiRequest('/gelisim')[2],'Gizlenen öneriler (2)'),'dismiss without deleting the original review');
    check($act(['decision'=>'restore']+$review)[0]===302 && $act(['decision'=>'restore']+$review)[0]===422,'restore and stale restore');
    $act($review);
    $db->prepare('UPDATE mistakes SET revision=revision+1,review_on=? WHERE id=?')->execute([$day(2),$old]);
    check(isset($growth->report($user,$weekRange)['suggestions']['active']['review-'.$old]),'new review version is visible');
    $addRecord($user,'questions',0,$c,'',5);
    check(!$growth->report($user,$weekRange)['suggestions']['hidden'] && $act($pref)[0]===422,'new practice resolves even hidden recommendation');
    $db->prepare('DELETE FROM study_records WHERE user_id=? AND topic_id=? AND entry_kind=? AND studied_on=?')
        ->execute([$user,$c,'questions',$day(0)]);
    check(isset($growth->report($user,$weekRange)['suggestions']['hidden']['video-'.$candidate]),'recalculation after practice deletion respects prior snooze');
    $db->prepare('DELETE FROM study_records WHERE id=?')->execute([$candidate]);
    check(!$db->query("SELECT COUNT(*) FROM suggestion_choices WHERE user_id=$user AND video_id IS NOT NULL")->fetchColumn(),
        'removed source cascades stored preference');
} finally {
    foreach ($usersGrowth as [$person]) $db->prepare('DELETE FROM users WHERE id=?')->execute([$person]);
    unlink($apiCookie);
}
