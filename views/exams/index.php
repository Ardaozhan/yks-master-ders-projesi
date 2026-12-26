<?php
declare(strict_types=1);
use App\Core\ExamFormat;

$label = static fn ($row) => $row['label'].' · '.$row['question_count'].' soru · '.$row['rules_year'];
$historyUrl = static fn ($n) => url('/denemeler?'.http_build_query(['seri'=>$chosen,'sayfa'=>$n]));
?>
<section class="journal exams">
    <div class="line page-heading">
        <h1>Denemelerim</h1>
        <a class="button" href="<?= e(url('/denemeler/yeni'.($chosen ? '?'.http_build_query(['tip'=>$chart['format_code'],'adet'=>$chart['question_count']]) : ''))) ?>">Deneme ekle</a>
    </div>
    <?php if (!$series): ?>
        <div class="exam-banner">
            <div>
                <h2>İlk denemeni ekle</h2>
                <p>Deneme türünü seç ve her testteki doğru, yanlış sayılarını gir. Netlerini hesaplayıp önceki sonuçlarınla karşılaştıralım.</p>
            </div>
            <div class="exam-start">
                <?php foreach (ExamFormat::formats()['Genel denemeler'] as $code=>$name): ?>
                    <a href="<?= e(url('/denemeler/yeni?tip='.$code)) ?>"><?= e($name) ?> <span aria-hidden="true">↗</span></a>
                <?php endforeach; ?>
                <a href="<?= e(url('/denemeler/yeni?tip=tyt-math#format')) ?>">Branş seç <span aria-hidden="true">↗</span></a>
            </div>
        </div>
        <p class="exam-note">Deneme sonuçların ayrı tutulur. Günlük soru sayına aynı soruları tekrar eklemene gerek yok.</p>
    <?php else: ?>
        <form class="exam-switch" method="get" action="<?= e(url('/denemeler')) ?>">
            <label for="series">Deneme geçmişini filtrele</label>
            <div class="exam-picker">
                <select id="series" name="seri">
                    <option value="">Tüm denemeler</option>
                    <?php foreach ($series as $key=>$group): ?>
                        <option value="<?= e($key) ?>" <?= $key === $chosen ? 'selected' : '' ?>><?= e($label($group)) ?></option>
                    <?php endforeach; ?>
                </select>
                <button>Göster</button>
            </div>
        </form>
        <section class="exam-banner" aria-labelledby="exam-trend">
            <div>
                <h2 id="exam-trend">Net gelişimi</h2>
                <p><?= e($label($chart)) ?></p>
                <?php if ($points):
                    $last = count($points)-1;
                    $latest = (int)$points[$last]['quarters'];
                ?>
                    <p class="exam-value"><?= e(ExamFormat::net($latest)) ?> net</p>
                    <a href="<?= e(url('/denemeler/sonuc?id='.$points[$last]['id'])) ?>"><?= e($points[$last]['name']) ?> →</a>
                    <?php if ($last): ?>
                        <p>Önceki sonuca göre <?= e(ExamFormat::net($latest-$points[$last-1]['quarters'],true)) ?> net</p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <?php if (count($points) > 1): ?>
                <?php require __DIR__.'/trend.php'; ?>
            <?php elseif ($points): ?>
                <p>Aynı türde ve aynı soru sayısında ikinci denemeni tamamladığında net değişimini burada göreceksin.</p>
            <?php else: ?>
                <p>Bu grupta henüz tüm bölümleri girilmiş bir deneme yok. Aşağıdan bir kayıt açıp eksikleri tamamlayabilirsin.</p>
            <?php endif; ?>
        </section>
        <p class="exam-note">Grafikte aynı tür, sınav düzeni ve soru sayısındaki son 8 tam kayıt karşılaştırılır. Eksik bölümlü denemeler yalnızca listede yer alır.</p>
        <h2><?= $chosen ? e($chart['label']) : 'Tüm denemeler' ?></h2>
        <?php require __DIR__.'/rows.php'; ?>
        <nav class="line" aria-label="Deneme geçmişi sayfaları">
            <?php if ($page > 1): ?><a href="<?= e($historyUrl($page-1)) ?>">← Daha yeni</a><?php endif; ?>
            <?php if ($more): ?><a href="<?= e($historyUrl($page+1)) ?>">Daha eski →</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
