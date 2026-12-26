<?php
declare(strict_types=1);
require __DIR__.'/period.php';
?>
<section class="logbook" aria-label="Haftalık çalışmalar">
    <div class="log-totals">
            <dl>
                <div><dt>Soru</dt><dd><?= $questionTotal ?></dd></div>
                <div><dt>Video</dt><dd><?= $sum('videos') ?></dd></div>
                <div><dt>Konu</dt><dd><?= $sum('lessons') ?></dd></div>
                <div><dt>Deneme</dt><dd><?= count($exams) ?></dd></div>
            </dl>
        <?php if ($questionTotal): ?>
        <details class="week-results">
            <summary><?= $answered ? '%'.round(100*$sum('correct')/$answered).' doğruluk' : 'Soru sonuçları' ?> · <?= $detailed ?> / <?= $questionTotal ?> soru</summary>
            <?php require __DIR__.'/results.php'; ?>
        </details>
        <?php endif; ?>
    </div>
</section>
