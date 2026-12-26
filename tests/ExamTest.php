<?php
declare(strict_types=1);

use App\Core\{Database, ExamFormat};
use App\Repositories\ExamRepository;

$answers = static fn ($correct, $wrong) => ['correct_answers'=>(string)$correct,'wrong_answers'=>(string)$wrong];
$baseExam = ['taken_on'=>'2026-01-02','name'=>'Deneme <bir>', 'publisher'=>'A & B','note'=>'<özel>'];
foreach (['tyt'=>120,'ayt-say'=>80,'ayt-ea'=>80,'ayt-soz'=>80,'ayt-all'=>160] as $code=>$total) {
    $rows = [];
    foreach (ExamFormat::get($code)['sections'] as $section=>[, $length]) $rows[$section]=$answers($length,0);
    [$parsed,$errors] = ExamFormat::validate($code, $baseExam+['sections'=>$rows,'question_count'=>'999']);
    check(!$errors && $parsed['question_count']===$total && array_sum(array_column($parsed['sections'],'correct_answers'))===$total,
        $code.' scored length fixed on server');
}
check(ExamFormat::net(ExamFormat::quarters(0,3))==='-0,75' && ExamFormat::net(111,true)==='+27,75','quarter units and signed differences');
$partial = $baseExam + ['tip'=>'tyt','sections'=>['tyt-tr'=>$answers(30,5)]];
[$parsed,$errors] = ExamFormat::validate('tyt',$partial);
check(!$errors && $parsed['sections']['tyt-tr']['blank_answers']===5 && $parsed['sections']['tyt-math']['blank_answers']===null,
    'unknown section is distinct from unanswered questions');
foreach ([
    'missing name'=>['name'=>'  '], 'future date'=>['taken_on'=>date('Y-m-d',strtotime('+1 day'))],
    'invalid date'=>['taken_on'=>'2025-02-29'], 'all omitted'=>['sections'=>[]], 'wrong type'=>['sections'=>'a'],
    'unknown section'=>['sections'=>['ayt-tr'=>$answers(2,1)]], 'array'=>['sections'=>['tyt-tr'=>['wrong_answers'=>[]]+$answers(4,0)]],
    'only blanks'=>['sections'=>['tyt-tr'=>['blank_answers'=>'40']]], 'fraction'=>['sections'=>['tyt-tr'=>$answers('2.5',1)]],
    'negative'=>['sections'=>['tyt-tr'=>$answers(-1,2)]], 'too many'=>['sections'=>['tyt-tr'=>$answers(39,2)]],
    'wrong sum'=>['sections'=>['tyt-tr'=>$answers(20,10)+['blank_answers'=>'9']]], 'long note'=>['note'=>str_repeat('ç',501)]
] as $scenario=>$override) {
    check((bool)ExamFormat::validate('tyt',$override+$partial)[1],'exam rejects '.$scenario);
}
$branch = $baseExam + ['tip'=>'tyt-math','question_count'=>'10','sections'=>['tyt-math'=>$answers(0,3)]];
foreach (['0','1.5','1000',''] as $badLength) {
    check((bool)ExamFormat::validate('tyt-math',['question_count'=>$badLength]+$branch)[1],'invalid branch length '.$badLength);
}

if (!function_exists('apiRequest') || !is_file(dirname(__DIR__).'/config/config.php')) return;
$db = Database::connection();
$repo = new ExamRepository();
$apiCookie = tempnam(__DIR__,'cookie-');
$examAccounts = [];
try {
    foreach (['main','other'] as $key) {
        $email = 'exam-'.bin2hex(random_bytes(6)).'@test.local';
        $db->prepare("INSERT INTO users (full_name,email,password_hash,role,student_type) VALUES (?,?,?,'student','graduate')")
            ->execute([$key,$email,password_hash('Password123',PASSWORD_DEFAULT)]);
        $examAccounts[$key] = [(int)$db->lastInsertId(),$email];
    }
    [$owner,$email] = $examAccounts['main'];
    $other = $examAccounts['other'][0];
    check(apiRequest('/denemeler')[0]===302,'exam authentication');
    preg_match('/name="_csrf" value="([^"]+)"/',apiRequest('/giris')[2],$match);
    apiRequest('/giris','POST',http_build_query(['email'=>$email,'password'=>'Password123','_csrf'=>$match[1]]));
    [$status,,$page] = apiRequest('/denemeler');
    check($status===200 && str_contains($page,'İlk denemeni ekle'),'empty exam history');
    preg_match('/name="csrf-token" content="([^"]+)"/',$page,$match);
    $token = $match[1];
    $deleteExam = '/denemeler/sil';
    $detail = '/denemeler/sonuc?id=';
    $editExam = '/denemeler/duzenle?id=';
    $sendExam = static fn ($data,$path='/denemeler/kaydet') => apiRequest($path,'POST',
        http_build_query($data+['_csrf'=>$token,'request_key'=>bin2hex(random_bytes(16))]));
    [$status,,$form] = apiRequest('/denemeler/yeni?tip=ayt-ea&tarih=2025-12-16');
    check($status===200 && str_contains($form,'value="2025-12-16"') && str_contains($form,'sections[ayt-lit]')
        && str_contains($form,'sections[ayt-math]') && !str_contains($form,'sections[ayt-science]'),'EA form and journal date');
    check(apiRequest('/denemeler/yeni?tip=unknown')[0]===404 && apiRequest('/denemeler/duzenle')[0]===404,'invalid exam routes');
    check($sendExam(['_csrf'=>'bad']+$partial)[0]===403,'exam write csrf');
    check($sendExam(['sections'=>['tyt-tr'=>$answers(30,11)]]+$partial)[0]===422 && !$repo->series($owner),'invalid scores never written');
    $request = ['request_key'=>bin2hex(random_bytes(16))]+$partial;
    check($sendExam($request)[0]===302 && $sendExam($request)[0]===302 && count($repo->history($owner,null))===1,'exam save is idempotent');
    $first = (int)$repo->history($owner,null)[0]['id'];
    $exam = $repo->find($owner,$first);
    check((int)$exam['missing']===3 && (int)$exam['quarters']===115 && !$repo->history($owner,$exam,0,true),'partial excluded from trend');
    $page = apiRequest($detail.$first)[2];
    check(str_contains($page,'3 bölüm eksik') && str_contains($page,'28,75 net') && str_contains($page,'Deneme &lt;bir&gt;')
        && str_contains($page,'A &amp; B') && str_contains($page,'&lt;özel&gt;'),'partial score, escaped metadata and note');
    check(str_contains(apiRequest($editExam.$first)[2],'value="30"'),'saved counts repopulate form');
    $full = $partial;
    $full['sections'] += ['tyt-math'=>$answers(0,0),'tyt-social'=>$answers(5,2),'tyt-science'=>$answers(10,4)];
    $update = ['id'=>$first,'revision'=>1]+$full;
    check($sendExam(['tip'=>'ayt-say']+$update)[0]===422,'cannot switch type in edit');
    check($sendExam($update)[0]===302 && $sendExam($update)[0]===422,'stale edit rejected');
    $exam = $repo->find($owner,$first);
    check(!(int)$exam['missing'] && (int)$exam['quarters']===169 && (int)$exam['sections']['tyt-math']['blank_answers']===40,
        'explicit zeroes clear missing flag');
    check($sendExam(['name'=>'İkinci','taken_on'=>'2026-01-04','sections'=>['tyt-tr'=>$answers(32,4)]+$full['sections']]+$full)[0]===302,
        'second comparable exam');
    $second = (int)$repo->history($owner,null)[0]['id'];
    $sendExam(['name'=>'Aradaki eksik','taken_on'=>'2026-01-03']+$partial);
    $page = apiRequest($detail.$second)[2];
    check(str_contains($page,'+2,25 net') && str_contains($page,'<td>+2,25</td>') && str_contains($page,'Deneme &lt;bir&gt;'),
        'previous comparison skips incomplete attempts and uses date before insertion order');
    check($sendExam($branch)[0]===302 && $sendExam(['question_count'=>'20','name'=>'Uzun branş']+$branch)[0]===302,'custom length branch exams');
    check(str_contains(apiRequest('/denemeler/yeni?tip=tyt-math&adet=10')[2],'inputmode="numeric" value="10"'),
        'add next branch exam keeps selected length');
    $short = $repo->history($owner,['format_code'=>'tyt-math','rules_year'=>2026,'question_count'=>10],0,true);
    check(count($short)===1 && (int)$short[0]['quarters']===-3 && str_contains(apiRequest($detail.$short[0]['id'])[2],'-0,75 net'),
        'negative branch net persists and different lengths never compare');
    $page = apiRequest('/denemeler?seri=tyt-2026-120')[2];
    check(str_contains($page,'Son 2 denemede net değişimi') && !str_contains($page,'Uzun branş')
        && str_contains($page,'Aradaki eksik') && str_contains($page,'44,50 net'),'history filter with complete-only chart');
    $day = apiRequest('/bugun?tarih=2026-01-04')[2];
    $week = apiRequest('/haftalik?hafta=2026-01-04')[2];
    check(str_contains($day,'İkinci') && !str_contains($day,'Aradaki eksik') && str_contains($week,'Haftanın denemeleri (5)')
        && !str_contains($week,'Bu hafta için kayıt yok') && str_contains($week,'<dt>Soru</dt><dd>0</dd>'),'exams appear on correct day and week without counting as practice');
    check(str_contains($day,'<small>3 deneme</small>') && str_contains($week,'<dt>Deneme</dt><dd>5</dd>'),
        'week strip and weekly metrics count individual attempts');
    [$foreignData] = ExamFormat::validate('tyt',['name'=>'Gizli sonuç']+$full);
    $foreign = $repo->save($other,null,0,$foreignData,bin2hex(random_bytes(16)));
    $foreignRequest = ['id'=>$foreign,'revision'=>1,'confirm'=>'yes'];
    check(apiRequest($detail.$foreign)[0]===404 && apiRequest($editExam.$foreign)[0]===404
        && $sendExam($foreignRequest+$full)[0]===404 && $sendExam($foreignRequest,$deleteExam)[0]===404
        && !str_contains(apiRequest('/denemeler')[2],'Gizli sonuç') && $repo->find($other,$foreign)['name']==='Gizli sonuç','private read, update, delete and history');
    $remove = ['id'=>$first,'revision'=>2,'confirm'=>'yes'];
    check($sendExam(['confirm'=>'no']+$remove,$deleteExam)[0]===403 && $sendExam(['_csrf'=>'bad']+$remove,$deleteExam)[0]===403,
        'delete requires explicit confirmation and csrf');
    $sendExam(['revision'=>1]+$remove,$deleteExam);
    check($repo->find($owner,$first)!==null,'outdated delete blocked');
    check($sendExam($remove,$deleteExam)[0]===302 && !$repo->find($owner,$first)
        && !$db->query('SELECT COUNT(*) FROM practice_exam_sections WHERE exam_id='.$first)->fetchColumn(),'delete removes sections');
    for ($i=1;$i<=12;$i++) {
        [$fixture] = ExamFormat::validate('tyt',['name'=>'Seri '.$i]+$full);
        $repo->save($owner,null,0,$fixture,bin2hex(random_bytes(16)));
    }
    $page = apiRequest('/denemeler?seri=tyt-2026-120')[2];
    $older = apiRequest('/denemeler?seri=tyt-2026-120&sayfa=2')[2];
    check(str_contains($page,'Son 8 denemede net değişimi') && str_contains($page,'sayfa=2')
        && str_contains($older,'Seri 1</b>') && !str_contains($older,'Uzun branş'),'limited series and filtered pages');
} finally {
    foreach ($examAccounts as [$id]) $db->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
    unlink($apiCookie);
}
