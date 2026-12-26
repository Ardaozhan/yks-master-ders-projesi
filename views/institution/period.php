<?php
declare(strict_types=1);
$path = !empty($example) ? '/kurum/ornek' : (isset($member) ? '/kurum/ogrenci' : '/kurum/panel');
$path .= '?sinif='.$class.(isset($member) ? '&uye='.$member : '');
?>
<div class="line">
    <p><?= e(date('d.m.Y',strtotime($start))) ?> – <?= date('d.m.Y') ?></p>
    <nav class="segments" aria-label="Rapor dönemi">
        <?php foreach ([7,30] as $range): ?>
            <a href="<?= e(url($path.'&gun='.$range)) ?>" <?= $days===$range ? 'aria-current="page"' : '' ?>>Son <?= $range ?> gün</a>
        <?php endforeach; ?>
    </nav>
</div>
<p>Yalnızca katılım sonrası kayıtlar gösterilir. Kayıt olmaması öğrencinin çalışmadığı anlamına gelmez.</p>
