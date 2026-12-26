<?php
declare(strict_types=1);
use App\Core\GrowthReport;

$current = $report['current'];
$previous = $report['previous'];
$daily = $report['daily'];
$max = max(1,max(array_column($daily,'questions')));
$formatDay = static fn ($date)=>date('d.m.Y',strtotime($date));
$history = static function (string $kind='', ?int $subject=null, bool $past=false) use ($range): string {
    $filters = ['baslangic'=>$range[$past ? 'previousStart' : 'start'],'bitis'=>$range[$past ? 'previousEnd' : 'end']];
    if ($kind!=='') $filters['tur']=$kind;
    if ($subject!==null) $filters += $subject ? ['ders'=>$subject] : ['serbest'=>1];
    return url('/gecmis?'.http_build_query($filters));
};
$answered = $current['correct']+$current['wrong'];
$volume = $current['questions'];
$covered = $current['detailed'];
$oldAnswered = $previous['correct']+$previous['wrong'];
$hasWork = $volume || $current['video'] || $current['topic'] || $exams;
?>
<section class="journal growth">
    <div class="line page-heading">
        <h1>Gelişimim</h1>
        <nav class="segments" aria-label="Rapor seçimi">
            <?php foreach ([7,30] as $window): ?>
                <a href="<?= e(url('/gelisim?gun='.$window)) ?>" <?= $days===$window ? 'aria-current="page"' : '' ?>>Son <?= $window ?> gün</a>
            <?php endforeach; ?>
            <a href="<?= e(url('/haftalik')) ?>">Haftalık özet</a>
        </nav>
    </div>
    <div class="line report-range">
        <strong><?= $formatDay($range['start']) ?> – <?= $formatDay($range['end']) ?></strong>
        <a href="#oneriler">Öneriler (<?= count($report['suggestions']['active']) ?>) ↓</a>
    </div>
    <?php if (!$hasWork): ?>
        <section class="growth-banner">
            <h2>Bu dönem için henüz kayıt yok</h2>
            <p>Bir soru seti, video, konu çalışması veya deneme eklediğinde sonuçların burada görünecek.</p>
            <a href="<?= e(url('/bugun')) ?>">Günlüğü aç →</a>
        </section>
    <?php else: ?>
        <section class="growth-banner" aria-label="Günlük çalışma dağılımı">
            <div class="growth-totals">
                <?php foreach (['questions'=>'Pratik sorusu','video'=>'Video','topic'=>'Konu çalışması'] as $kind=>$label): ?>
                    <a href="<?= e($history($kind)) ?>"><b><?= (int)$current[$kind] ?></b><?= $label ?></a>
                <?php endforeach; ?>
                <a href="#denemeler"><b><?= count($exams) ?></b>Deneme</a>
            </div>
            <?php if ($volume): ?>
                <figure>
                    <figcaption>Günlük soru sayısı · Bir günü seçerek kayıtlarını aç</figcaption>
                    <div class="growth-chart days-<?= $days ?>">
                        <?php foreach (($days===30 ? array_reverse($daily,true) : $daily) as $date=>$values):
                            $value = $values['questions'];
                            $label = $formatDay($date).' · '.$value.' soru, '.$values['video'].' video, '.$values['topic'].' konu çalışması';
                        ?>
                            <a href="<?= e(url('/bugun?tarih='.$date)) ?>" aria-label="<?= e($label) ?>" title="<?= e($label) ?>">
                                <span class="bar-space">
                                    <?php if ($value): ?><b style="height:<?= max(.8,round(100*$value/$max,2)) ?>%"><span><?= $value ?></span></b><?php endif; ?>
                                </span>
                                <time datetime="<?= e($date) ?>"><?= date($days===7 ? 'd.m' : 'd',strtotime($date)) ?></time>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </figure>
            <?php endif; ?>
        </section>
    <?php endif; ?>
    <section class="period-change">
        <h2>Önceki <?= $days ?> günle karşılaştır</h2>
        <a href="<?= e($history('',null,true)) ?>"><?= $formatDay($range['previousStart']) ?> – <?= $formatDay($range['previousEnd']) ?> kayıtları</a>
        <?php if (!$previous['questions'] && !$previous['video'] && !$previous['topic']): ?>
            <p>Önceki dönemde soru, video veya konu kaydı bulunmadığı için değişim hesaplanmadı.</p>
        <?php else: ?>
            <dl>
                <?php foreach (['questions'=>'Soru','video'=>'Video','topic'=>'Konu çalışması'] as $key=>$name):
                    $change = $current[$key]-$previous[$key];
                ?>
                    <div><dt><?= $name ?></dt><dd>
                        <a href="<?= e($history($key,null,true)) ?>"><?= $previous[$key] ?></a> →
                        <a href="<?= e($history($key)) ?>"><?= $current[$key] ?></a>
                        <small>(<?= $change>0 ? '+' : '' ?><?= $change ?>)</small>
                    </dd></div>
                <?php endforeach; ?>
            </dl>
            <?php if ($previous['questions'] || $volume): ?>
                <div class="rate-comparison">
                    <p><a href="<?= e($history('questions',null,true)) ?>">Önceki dönemde <?= $previous['questions'] ?> sorudan <?= $previous['detailed'] ?> tanesinin dağılımı var.</a>
                        <?= $oldAnswered ?> yanıtın <?= $previous['correct'] ?> tanesi doğru.</p>
                    <?php if ($covered && $previous['detailed']): ?>
                        <p>Yanıtlama <strong><?= GrowthReport::percent($oldAnswered,$previous['detailed']) ?> → <?= GrowthReport::percent($answered,$covered) ?></strong></p>
                    <?php endif; ?>
                    <?php if ($answered && $oldAnswered): ?>
                        <p>Doğruluk <strong><?= GrowthReport::percent($previous['correct'],$oldAnswered) ?> → <?= GrowthReport::percent($current['correct'],$answered) ?></strong></p>
                    <?php else: ?>
                        <p>Doğruluğu karşılaştırmak için iki dönemde de sonucu bilinen işaretli soru gerekiyor.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <p>Yalnızca kaydettiğin çalışmalar sayılır.</p>
        <?php endif; ?>
    </section>
    <?php if ($volume): ?>
        <section class="growth-results">
            <div>
                <h2>Soruların ne kadarını yanıtladın?</h2>
                <p><a href="<?= e($history('questions')) ?>"><?= $volume ?> sorunun <?= $covered ?> tanesinde sonuç dağılımı var.</a></p>
                <?php if ($covered): ?>
                    <div class="distribution" aria-hidden="true">
                        <?php foreach (['correct','wrong','blank'] as $kind): ?>
                            <span class="<?= $kind ?>" style="width:<?= round(100*$current[$kind]/$covered,3) ?>%"></span>
                        <?php endforeach; ?>
                    </div>
                    <p><?= $current['correct'] ?> doğru · <?= $current['wrong'] ?> yanlış · <?= $current['blank'] ?> boş</p>
                <?php endif; ?>
                <?php if ($covered<$volume): ?><p><?= $volume-$covered ?> sorunun doğru, yanlış ve boş dağılımı eksik. Bu sorular oranlara dahil edilmedi.</p><?php endif; ?>
            </div>
            <dl>
                <div><dt>Yanıtlama</dt><dd><?= GrowthReport::percent($answered,$covered) ?><small><?= $answered ?> işaretli / <?= $covered ?> sonuçlu soru</small></dd></div>
                <div><dt>Doğruluk</dt><dd><?= GrowthReport::percent($current['correct'],$answered) ?><small><?= $current['correct'] ?> doğru / <?= $answered ?> işaretli soru</small></dd></div>
            </dl>
            <?php if (!$answered): ?><p>Doğruluk için sonucu bilinen en az bir işaretli soru gerekiyor.</p><?php endif; ?>
        </section>
    <?php endif; ?>
    <?php if ($report['subjects']): ?>
        <section>
            <h2>Derslere göre çalışmalar</h2>
            <div class="table-wrap" tabindex="0" role="region" aria-label="Derslere göre sonuçlar">
                <table>
                    <thead><tr><th>Ders</th><th>Soru</th><th>Video</th><th>Konu çalışması</th><th>Sonucu girilen</th><th>Yanıtlama</th><th>Doğruluk</th></tr></thead>
                    <tbody>
                        <?php foreach ($report['subjects'] as $id=>$s):
                            $marked = $s['correct']+$s['wrong'];
                        ?>
                            <tr><th scope="row"><a href="<?= e($history('',$id)) ?>"><?= e($s['label']) ?></a></th>
                                <?php foreach (['questions','video','topic'] as $kind): ?>
                                    <td><a href="<?= e($history($kind,$id)) ?>"><?= $s[$kind] ?></a></td>
                                <?php endforeach; ?>
                                <td><?= $s['detailed'] ?> / <?= $s['questions'] ?></td>
                                <td><?= GrowthReport::percent($marked,$s['detailed']) ?></td>
                                <td><?= GrowthReport::percent($s['correct'],$marked) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p>Bir sayıyı seçerek ilgili kayıtları açabilirsin. Çizgi, oran için yeterli bilgi olmadığını gösterir.</p>
        </section>
    <?php endif; ?>
    <?php require __DIR__.'/exams.php'; ?>
    <?php require __DIR__.'/suggestions.php'; ?>
</section>
