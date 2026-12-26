<?php
declare(strict_types=1);
use App\Core\LearningEntry;
$sum = static fn (string $column): int => (int) array_sum(array_column($period, $column));
$questionTotal = $sum('questions');
$answered = $sum('correct') + $sum('wrong');
$detailed = $sum('detailed');
$daily = $view === 'plan/today';
$history = '/gecmis?'.http_build_query([
    'baslangic'=>$daily ? $date : $start->format('Y-m-d'),
    'bitis'=>$daily ? $date : $end->format('Y-m-d'),
    'tur'=>'questions',
]);
?>
<section class="logbook" aria-label="<?= $daily ? 'Çalışma günlüğü' : 'Haftalık çalışmalar' ?>">
    <div class="log-totals">
        <h2><?= $daily ? ($isToday ? 'Merhaba, '.e($firstName) : 'Günlük çalışmalar') : 'Haftanın özeti' ?></h2>
        <?php if (!$questionTotal && !$sum('videos') && !$sum('lessons') && $daily && !$exams): ?>
            <p class="log-prompt"><?= $isToday ? 'Bugün ne çalıştın?' : 'O gün ne çalıştın?' ?></p>
        <?php else: ?>
            <dl>
                <div><dt>Soru</dt><dd><?= $questionTotal ?></dd></div>
                <div><dt>Video</dt><dd><?= $sum('videos') ?></dd></div>
                <div><dt>Konu çalışması</dt><dd><?= $sum('lessons') ?></dd></div>
                <?php if ($exams): ?><div><dt>Deneme</dt><dd><?= count($exams) ?></dd></div><?php endif; ?>
            </dl>
        <?php endif; ?>
        <?php if ($detailed): ?>
            <p><?= $sum('correct') ?> doğru · <?= $sum('wrong') ?> yanlış · <?= $sum('blanks') ?> boş</p>
            <p><a href="<?= e(url($history.'&sonuc=detayli')) ?>"><?= $detailed ?> sorunun sonucu var.</a>
                <?php if ($answered): ?>
                    <?= $answered ?> işaretli sorudan <?= $sum('correct') ?> doğru. İşaretlenenlerde doğruluk %<?= round(100 * $sum('correct') / $answered) ?>.
                <?php else: ?>
                    İşaretli soru olmadığı için doğruluk hesaplanmadı.
                <?php endif; ?>
            </p>
        <?php elseif ($questionTotal): ?>
            <p>Doğru, yanlış ve boş sayılarını eklersen sonuç dağılımını görebilirsin.</p>
        <?php endif; ?>
        <?php if ($questionTotal > $detailed): ?>
            <p><a href="<?= e(url($history.'&sonuc=eksik')) ?>"><?= $questionTotal - $detailed ?> sorunun yalnızca adedi girildi.</a></p>
        <?php endif; ?>
    </div>
    <?php if ($daily): ?>
        <nav class="log-actions" aria-label="Günlüğe ekle">
            <?php foreach (LearningEntry::LABELS as $code=>$name): ?>
                <a href="<?= e(url('/gunluk?tur='.$code.'&tarih='.$date)) ?>"><?= $name ?> ekle <span aria-hidden="true">↗</span></a>
            <?php endforeach; ?>
            <a href="<?= e(url('/denemeler/yeni?tarih='.$date)) ?>">Deneme ekle <span aria-hidden="true">↗</span></a>
        </nav>
    <?php endif; ?>
</section>
