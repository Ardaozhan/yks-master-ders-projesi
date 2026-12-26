<?php
declare(strict_types=1);
date_default_timezone_set('Europe/Istanbul');
require __DIR__.'/ClassExample.php';
$days = ($_GET['gun'] ?? '') === '30' ? 30 : 7;
$data = App\Core\ClassExample::report($days, null);
$students = $data['students'];
$topics = $data['topics'];
$room = $data['classes'][1];
$names = ['questions'=>'Soru','videos'=>'Video','lessons'=>'Konu çalışması','exams'=>'Deneme'];
$total = array_sum(array_column($students,'questions'));
$absent = array_filter($students,static fn($row)=>!$row['last_study'] && !$row['last_exam']);
$filter = $absent && ($_GET['kayit'] ?? '')==='yok';
$origin = 'http://127.0.0.1:8000';
function e(string $text): string { return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function labelDate(string $stamp): string {
    $month = ['','Ocak','Şubat','Mart','Nisan','Mayıs','Haziran','Temmuz','Ağustos','Eylül','Ekim','Kasım','Aralık'];
    $time = strtotime($stamp);
    return date('j',$time).' '.$month[(int)date('n',$time)];
}
?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>12-A sınıf raporu · YKS MASTER</title>
<link rel="stylesheet" href="class.css">
</head>
<body>
<header class="wrap">
    <a class="brand" href="<?= $origin ?>/">YKS MASTER<span aria-hidden="true"> /</span></a>
    <span class="mode">Danışman paneli</span>
    <a class="login" href="<?= $origin ?>/kurum">Kurum girişi <span aria-hidden="true">↗</span></a>
</header>
<main>
    <section class="cover" aria-labelledby="class-name">
        <div class="wrap">
            <img src="/assets/images/campus-840.webp" alt="" width="840" height="1050" fetchpriority="high">
            <div class="summary">
                <p><?= e($room['institution']) ?></p>
                <h1 id="class-name"><span><?= e($room['name']) ?></span> Sınıf raporu</h1>
                <dl>
                    <?php foreach ($names as $column=>$label): ?>
                    <div><dt><?= $label ?></dt><dd><?= array_sum(array_column($students,$column)) ?></dd></div>
                    <?php endforeach; ?>
                </dl>
            </div>
        </div>
    </section>
    <div class="wrap">
        <div class="context">
            <nav aria-label="Rapor dönemi">
                <?php foreach ([7,30] as $d): ?>
                <a href="?gun=<?= $d ?>" <?= $days===$d?'aria-current="page"':'' ?>>Son <?= $d ?> gün</a>
                <?php endforeach; ?>
            </nav>
            <time><?= labelDate($data['start']) ?> – <?= labelDate(date('Y-m-d')) ?> <?= date('Y') ?></time>
            <span class="demo">Örnek sınıf · Veriler kurgusaldır.</span>
        </div>
        <div class="reports">
            <section id="ogrenciler" aria-labelledby="roster">
                <div class="headline">
                    <h2 id="roster">Öğrenciler</h2>
                    <?php if ($absent): ?>
                        <a class="filter" href="?gun=<?= $days ?><?= $filter?'':'&amp;kayit=yok' ?>#ogrenciler"><?= $filter?'Tümünü göster':'Kayıt girmeyenler ('.count($absent).')' ?></a>
                    <?php endif; ?>
                </div>
                <div class="labels cells" aria-hidden="true"><span>Ad soyad</span><span>Soru</span><span>Video</span><span>Konu</span><span>Deneme</span><span></span></div>
                <ul>
                <?php foreach (($filter?$absent:$students) as $id=>$s):
                    $last = max($s['last_study'],$s['last_exam']);
                    $when = !$last ? 'Kayıt yok' : ($last===date('Y-m-d')?'Bugün':($last===date('Y-m-d',strtotime('-1 day'))?'Dün':labelDate($last)));
                ?>
                    <li>
                        <a class="cells person" href="<?= $origin ?>/kurum/ornek?uye=<?= $id ?>&amp;gun=<?= $days ?>">
                            <span class="name"><?= e($s['full_name']) ?><small><span class="prefix"><?= $last ? 'Son kayıt · ' : '' ?></span><span class="when"><?= $when ?></span></small></span>
                            <?php foreach ($names as $key=>$label): ?>
                                <span class="value"><?= $last ? $s[$key] : '—' ?><span class="unit"> <?= $label ?></span></span>
                            <?php endforeach; ?>
                            <span aria-hidden="true" class="arrow">→</span>
                        </a>
                    </li>
                <?php endforeach; ?>
                </ul>
                <p class="note"><?= count($students)-count($absent) ?> öğrenci kayıt girdi. Kayıt olmaması öğrencinin çalışmadığı anlamına gelmez.</p>
            </section>
            <section aria-labelledby="topics">
                <div class="headline"><h2 id="topics">Konu dağılımı</h2></div>
                <p class="hint">Sonuçları görmek için konu seçin.</p>
                <?php foreach ($topics as $topic):
                    $answered = $topic['correct']+$topic['wrong'];
                    $unknown = $topic['questions']-$answered-$topic['blanks'];
                ?>
                <details>
                    <summary>
                        <span class="course"><?= e($topic['subject']) ?></span>
                        <span class="topic"><?= e($topic['topic']) ?></span>
                        <strong><?= $topic['questions'] ?> soru</strong>
                        <meter aria-label="Toplam soru içindeki payı" min="0" max="<?= $total ?>" value="<?= $topic['questions'] ?>"></meter>
                    </summary>
                    <p><?= $topic['students'] ?> öğrenci · <?= $topic['videos'] ?> video · <?= $topic['lessons'] ?> konu çalışması</p>
                    <p><?= $topic['correct'] ?> doğru · <?= $topic['wrong'] ?> yanlış · <?= $topic['blanks'] ?> boş</p>
                    <?php if ($answered): ?><p><?= $answered ?> işaretli soruda doğruluk %<?= round(100*$topic['correct']/$answered) ?>.</p><?php endif; ?>
                    <?php if ($unknown): ?><p><?= $unknown ?> sorunun yalnız adedi biliniyor.</p><?php endif; ?>
                </details>
                <?php endforeach; ?>
            </section>
        </div>
    </div>
</main>
</body>
</html>
