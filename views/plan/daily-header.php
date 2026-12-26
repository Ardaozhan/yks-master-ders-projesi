<?php
declare(strict_types=1);
$previous = $day->modify('-1 day')->format('Y-m-d');
?>
<section class="hero" aria-label="Çalışma günlüğü">
    <div class="intro">
        <div class="calendar">
            <?php if ($date > '1000-01-01'): ?>
                <a id="previous" aria-label="Önceki gün" href="<?= e(url('/bugun?tarih='.$previous)) ?>">‹</a>
            <?php endif; ?>
            <details id="day-switch">
                <summary id="stamp" aria-label="<?= e($when) ?>, tarih seç"><?= e($when) ?></summary>
                <div class="date-menu">
                    <div class="line">
                        <?php if ($date > '1000-01-01'): ?><a href="<?= e(url('/bugun?tarih='.$previous)) ?>">Önceki gün</a><?php endif; ?>
                        <a href="<?= e(url('/bugun')) ?>">Bugün</a>
                        <?php if ($date < '9999-12-31'): ?><a href="<?= e(url('/bugun?tarih='.$next)) ?>">Sonraki gün</a><?php endif; ?>
                    </div>
                    <form class="date-row" method="get" action="<?= e(url('/bugun')) ?>">
                        <input aria-label="Tarih" id="date-picker" type="date" min="1000-01-01" max="9999-12-31" name="tarih" value="<?= e($date) ?>" required>
                        <button>Göster</button>
                    </form>
                </div>
            </details>
            <?php if ($date < '9999-12-31'): ?>
                <a id="next" aria-label="Sonraki gün" href="<?= e(url('/bugun?tarih='.$next)) ?>">›</a>
            <?php endif; ?>
        </div>
        <h1><?php if ($isToday): ?>Selam, <em><?= e($firstName) ?>!</em><?php else: ?><?= $future ? 'Günlük plan' : 'Günlüğüm' ?><?php endif; ?></h1>
        <?php if (!$future): ?>
            <dl>
                <div><dt>Soru</dt><dd><?= $questionTotal ?></dd></div>
                <div><dt>Video</dt><dd><?= $sum('videos') ?></dd></div>
                <div><dt>Konu</dt><dd><?= $sum('lessons') ?></dd></div>
                <div><dt>Deneme</dt><dd><?= count($exams) ?></dd></div>
            </dl>
            <div class="actions">
                <a class="primary" id="add-work" aria-haspopup="dialog" href="<?= e(url('/gunluk?tur=questions&tarih='.$date)) ?>"><span aria-hidden="true">+</span> Çalışma ekle</a>
                <?php if ($questionTotal): ?>
                <details class="result-details">
                    <summary id="result"><?= $answered ? '%'.round(100 * $sum('correct') / $answered).' doğruluk' : 'Soru sonuçları' ?></summary>
                    <div class="result-sheet">
                        <?php require __DIR__.'/results.php'; ?>
                        <?php if ($sum('wrong') + $sum('blanks')): ?>
                            <p>Yanlış defterine ekle</p>
                            <?php foreach ($records as $record):
                                if (!$record['wrong_answers'] && !$record['blank_answers']) continue; ?>
                                <a class="record-link" href="<?= e(url('/yanlislar/yeni?konu='.(int)$record['topic_id'])) ?>"><?= e($record['topic_name']) ?> →</a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </details>
                <?php endif; ?>
            </div>
            <?php require __DIR__.'/quick.php'; ?>
        <?php else: ?>
            <a class="primary" href="<?= e($addPlan) ?>">Plan ekle</a>
            <p><a href="<?= e(url('/bugun')) ?>">Bugüne dön</a></p>
        <?php endif; ?>
    </div>
    <canvas class="art" width="680" height="340" aria-hidden="true"
        data-mascot="<?= e(asset('/assets/js/mascot.min.js')) ?>"></canvas>
</section>
