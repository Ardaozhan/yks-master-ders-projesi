<?php
declare(strict_types=1);

use App\Core\{Database, ExamFormat, LearningEntry};
use App\Repositories\{ExamRepository, LearningRepository, MistakeRepository};

if (!function_exists('apiRequest') || !is_file(dirname(__DIR__).'/config/config.php')) return;

// One clean starting point per task. These are technical checks, never observations.
(static function (): void {
    global $apiCookie;
    $db = Database::connection();
    $topic = (string)$db->query("SELECT id FROM topics WHERE subject_id=2 AND name='Problemler'")->fetchColumn();
    $today = date('Y-m-d');
    $common = ['topic_id'=>$topic, 'studied_on'=>$today];
    $questions = ['entry_kind'=>'questions'] + $common;
    $test = ['question_count'=>'30','correct_answers'=>'21','wrong_answers'=>'6','blank_answers'=>'3'] + $questions;
    $video = ['entry_kind'=>'video','video_title'=>'Yaş problemleri 1','teacher'=>'Öğretmen %_1'] + $common;
    $entries = new LearningRepository();
    $exams = new ExamRepository();
    $key = static fn () => bin2hex(random_bytes(16));
    $field = static function (string $html, string $name): string {
        if (!preg_match('/name="'.$name.'" value="([^"]+)"/', $html, $m)) {
            throw new RuntimeException('Missing form field '.$name);
        }
        return $m[1];
    };
    $get = static fn (string $url) => apiRequest($url)[2];
    $post = static fn (string $url, array $data) => apiRequest($url, 'POST', http_build_query($data));
    $users = [];
    try {
        foreach (['A','B','C','D','E'] as $task) {
            $apiCookie = tempnam(sys_get_temp_dir(), 'yks-s7-');
            $email = $key().'@test.local';
            $password = $key();
            $db->prepare("INSERT INTO users (full_name,email,password_hash,role,student_type) VALUES (?,?,?,'student','graduate')")
                ->execute(['Pilot '.$task, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $users[$task] = $user = (int)$db->lastInsertId();
            $seed = static function (array $raw) use ($topic,$user,$entries,$key): int {
                [$data,$errors] = LearningEntry::validate($raw, [$topic=>'Problemler']);
                if ($errors) throw new RuntimeException('Invalid task fixture');
                return $entries->save($user, null, $data, $key());
            };
            $testId = $seed($test);
            $countId = $seed(['question_count'=>'20'] + $questions);
            $videoId = $seed($video);
            [$data] = ExamFormat::validate('tyt', ['name'=>'TYT 1','taken_on'=>$today,
                'sections'=>['tyt-math'=>['correct_answers'=>'30','wrong_answers'=>'6']]]);
            $examId = $exams->save($user, null, 0, $data, $key());
            $post('/giris', ['_csrf'=>$field($get('/giris'),'_csrf'), 'email'=>$email, 'password'=>$password]);
            $day = $get('/bugun');
            check(str_contains($day,'<dd>50</dd>') && str_contains($day,'Yaş problemleri 1'), "S7 $task independent baseline");
            $tokens = static fn (string $html) => ['_csrf'=>$field($html,'_csrf'),'request_key'=>$field($html,'request_key')];

            if ($task === 'A') {
                $form = $get('/gunluk?tur=questions');
                $payload = $tokens($form) + ['question_count'=>'25'] + $questions;
                check($post('/gunluk',$payload)[0]===302 && $post('/gunluk',$payload)[0]===302
                    && str_contains($get('/bugun'),'<dd>75</dd>')
                    && (int)$db->query("SELECT COUNT(*) FROM study_records WHERE user_id=$user AND topic_id=$topic
                        AND studied_on='$today' AND question_count=25")->fetchColumn()===1, 'S7 A single save on retry');
                $seed(['video_title'=>'Sadece A'] + $video);
            } elseif ($task === 'B') {
                $search = static fn ($q) => $get('/gecmis?tur=video&q='.rawurlencode($q));
                $result = $search('YAŞ PROBLEMLERİ 1');
                check(str_contains($result,'/gunluk?id='.$videoId.'">Yaş problemleri 1</a>')
                    && str_contains($result,date('d.m.Y')) && str_contains($get('/gunluk?id='.$videoId),'Yaş problemleri 1'),
                    'S7 B open video by Turkish title and date');
                $seed(['teacher'=>'Öğretmen XX1','video_title'=>'Başka video'] + $video);
                check(!str_contains($search('Öğretmen %_1'),'Başka video')
                    && str_contains($search('Öğretmen %_1'),'Yaş problemleri 1')
                    && !str_contains($search('%_2'),'Yaş problemleri 1') && !str_contains($search('Sadece A'),'Sadece A</a>')
                    && !str_contains($search('%'),'Sadece A</a>') && !str_contains($search('_x_'),'Yaş problemleri 1'),
                    'S7 B search scoped by owner with literal wildcards');
                check(!str_contains($search('<script>test</script>'),'<script>test</script>')
                    && str_contains($get('/gecmis?q[]=x'),'Geçerli bir arama')
                    && !str_contains($get('/gecmis?q[]=x'),'Yaş problemleri 1')
                    && str_contains($get('/gecmis?baslangic=2026%0001'),'Geçerli bir tarih')
                    && str_contains($search(str_repeat('ö',121)),'Geçerli bir arama'), 'S7 B malformed search feedback');
                for ($i=0;$i<20;$i++) $seed(['video_title'=>'Yaş çalışması '.$i] + $video);
                $page = $search('Yaş');
                check(preg_match('~href="(/gecmis\?[^"]*oturum=2)"~',$page,$link)===1
                    && str_contains($link[1],'q=Ya%C5%9F') && str_contains($link[1],'tur=video')
                    && str_contains($get(html_entity_decode($link[1])),'Yaş problemleri 1'), 'S7 B search pagination');
            } elseif ($task === 'C') {
                $form = $get('/gunluk?id='.$testId);
                $edit = ['id'=>$testId,'revision'=>$field($form,'revision'),'correct_answers'=>'22'] + $tokens($form) + $test;
                check($post('/gunluk',$edit)[0]===422 && (int)$entries->find($user,$testId)['correct_answers']===21,
                    'S7 C invalid distribution preserves original');
                check($post('/gunluk',['wrong_answers'=>'5']+$edit)[0]===302 && str_contains($get('/bugun'),'<dd>50</dd>'),
                    'S7 C fixed distribution keeps question count');
                $stale = $post('/gunluk',['request_key'=>$key(),'wrong_answers'=>'5']+$edit);
                $saved = $entries->find($user,$testId);
                check($stale[0]===422 && str_contains($stale[2],'Güncel kaydı aç') && (int)$saved['correct_answers']===22
                    && (int)$saved['wrong_answers']===5 && (int)$saved['blank_answers']===3,'S7 C reload after stale edit');
            } elseif ($task === 'D') {
                $source = $examId.':tyt-math';
                $tomorrow = date('Y-m-d',strtotime('+1 day'));
                $examPage = '/denemeler/sonuc?id='.$examId;
                $add = '/yanlislar/yeni?kaynak='.$source;
                $payload = $tokens($get($add)) + ['source'=>$source,'topic_id'=>$topic,'question'=>'Soru 8',
                    'original_result'=>'wrong','reason'=>'attention','review_on'=>$tomorrow];
                check(str_contains($get($examPage),$add) && $post('/yanlislar/yeni',$payload)[0]===302,'S7 D add from exam');
                $book = new MistakeRepository();
                $item = $book->listing($user,'all','attention',(int)$topic,$examId,1)[0];
                $detail = '/yanlislar/detay?id='.$item['id'];
                check($item['review_on']===$tomorrow && str_contains($get($examPage),$detail)
                    && str_contains($get($examPage),'Soru 8'), 'S7 D direct review link in exam');
                $retry = $tokens($get($detail)) + ['id'=>$item['id'],'revision'=>$item['revision'],'result'=>'right'];
                check($post('/yanlislar/cozum',$retry)[0]===302 && $book->find($user,(int)$item['id'])['last_result']==='right'
                    && !$book->find($users['A'],(int)$item['id']), 'S7 D linked result stays private');
            } else {
                foreach (['/haftalik','/bugun'] as $url) {
                    $page = $get($url);
                    check(str_contains($page,'<dd>50</dd>') && str_contains($page,'30 sorunun sonucu var.')
                        && str_contains($page,'27 işaretli') && str_contains($page,'doğruluk %78.'),"S7 E denominator $url");
                    foreach (['detayli'=>[$testId,$countId], 'eksik'=>[$countId,$testId]] as $kind=>[$yes,$no]) {
                        $matched = preg_match('~href="(/gecmis\?[^"]*sonuc='.$kind.')"~',$page,$link);
                        $history = $matched ? $get(html_entity_decode($link[1])) : '';
                        check($matched && str_contains($link[1],'baslangic=') && str_contains($link[1],'bitis=')
                            && str_contains($history,'/gunluk?id='.$yes.'"') && !str_contains($history,'/gunluk?id='.$no.'"')
                            && !str_contains($history,'Yaş problemleri 1'),"S7 E $url $kind records");
                    }
                }
                $seed(['studied_on'=>date('Y-m-d',strtotime('-8 days')),'correct_answers'=>'0',
                    'wrong_answers'=>'0','blank_answers'=>'30'] + $test);
                $empty = $get('/bugun?tarih='.date('Y-m-d',strtotime('-8 days')));
                check(str_contains($empty,'İşaretli soru olmadığı için doğruluk hesaplanmadı.')
                    && !str_contains($empty,'doğruluk %'), 'S7 E all blank questions do not imply zero accuracy');
                check(apiRequest($detail)[0]===404, 'S7 E other student cannot open D review');
            }
            unlink($apiCookie);
        }
    } finally {
        if (isset($apiCookie) && is_file($apiCookie)) unlink($apiCookie);
        foreach ($users as $id) {
            $db->prepare('DELETE FROM study_records WHERE user_id=?')->execute([$id]);
            $db->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
        }
    }
})();
