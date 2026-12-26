<?php
declare(strict_types=1);
use App\Core\ExamFormat;
?>
<section id="denemeler">
    <div class="line"><h2>Deneme netleri</h2><a href="<?= e(url('/denemeler')) ?>">Tüm geçmiş →</a></div>
    <?php if (!$series): ?>
        <p>Bu dönemde deneme kaydı yok. <a href="<?= e(url('/denemeler/yeni')) ?>">Deneme ekle</a></p>
    <?php else: ?>
        <p>Aynı tür, sınav düzeni ve soru sayısındaki tam kayıtlar karşılaştırılır. Fark, seçilen dönemin ilk ve son sonucu arasındadır.</p>
        <?php foreach ($series as $key=>$group):
            $points = array_reverse($group['complete']);
            $count = count($points);
        ?>
            <article class="growth-series">
                <div class="line">
                    <h3><a href="<?= e(url('/denemeler?seri='.$key)) ?>"><?= e($group['label']) ?></a></h3>
                    <?php if ($count>=2): ?>
                        <strong><?= e(ExamFormat::net($points[$count-1]['quarters']-$points[0]['quarters'],true)) ?> net fark</strong>
                    <?php else: ?><span>Karşılaştırma için iki tam sonuç gerekiyor.</span><?php endif; ?>
                </div>
                <?php if ($points): ?>
                    <ol class="net-sequence">
                        <?php foreach ($points as $row): ?>
                            <li><a href="<?= e(url('/denemeler/sonuc?id='.$row['id'])) ?>">
                                <b><?= ExamFormat::net((int)$row['quarters']) ?> net</b>
                                <?= $formatDay($row['taken_on']) ?> · <?= e($row['name']) ?>
                            </a></li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
                <?php foreach ($group['partial'] as $row): ?>
                    <p><a href="<?= e(url('/denemeler/sonuc?id='.$row['id'])) ?>"><?= e($row['name']) ?> · <?= $formatDay($row['taken_on']) ?></a>
                        · <?= (int)$row['missing'] ?> bölüm eksik, karşılaştırma dışında.</p>
                <?php endforeach; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
