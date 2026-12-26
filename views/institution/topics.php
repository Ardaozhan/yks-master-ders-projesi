<?php
declare(strict_types=1);
$totalQuestions = max(1, array_sum(array_column($topics, 'questions')));
?>
<h2><?= isset($member) ? 'Ders ve konu özeti' : 'Konu dağılımı' ?></h2>
<?php if (!$topics): ?>
    <p>Bu dönemde soru, video veya konu kaydı yok.</p>
<?php else: ?>
    <p>Sonuçları görmek için konu seçin.</p>
    <?php foreach ($topics as $row):
        $answered = (int)$row['correct'] + (int)$row['wrong'];
        $known = $answered + (int)$row['blanks'];
    ?>
        <details class="topic-result">
            <summary>
                <small><?= e($row['subject']) ?></small>
                <span class="line"><b><?= e($row['topic']) ?></b><strong><?= (int)$row['questions'] ?> soru</strong></span>
                <progress aria-label="Toplam soru içindeki payı" value="<?= (int)$row['questions'] ?>" max="<?= (int)$totalQuestions ?>"></progress>
            </summary>
            <?php if (!isset($member)): ?><p><?= (int)$row['students'] ?> öğrenci</p><?php endif; ?>
            <p><?= (int)$row['videos'] ?> video · <?= (int)$row['lessons'] ?> konu çalışması</p>
            <?php if ($known): ?>
                <p><?= (int)$row['correct'] ?> doğru · <?= (int)$row['wrong'] ?> yanlış · <?= (int)$row['blanks'] ?> boş</p>
                <p>Doğruluk <?= $answered ? '%'.round(100*$row['correct']/$answered).' ('.$answered.' işaretli)' : 'hesaplanamadı' ?></p>
            <?php endif; ?>
            <?php if ($row['questions'] > $known): ?><p><?= (int)$row['questions']-$known ?> sorunun yalnızca adedi girildi.</p><?php endif; ?>
        </details>
    <?php endforeach; ?>
    <p>Doğruluk yalnızca sonucu bilinen, işaretlenmiş sorulardan hesaplanır.</p>
<?php endif; ?>
