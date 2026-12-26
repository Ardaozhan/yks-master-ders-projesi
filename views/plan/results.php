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
