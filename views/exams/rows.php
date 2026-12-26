<?php
declare(strict_types=1);

use App\Core\ExamFormat;
?>
<ul class="exam-rows">
    <?php foreach ($exams as $item): ?>
        <li><a href="<?= e(url('/denemeler/sonuc?id='.$item['id'])) ?>">
            <span><b><?= e($item['name']) ?></b><?= $item['publisher'] ? ' · '.e($item['publisher']) : '' ?>
                <small><?= e(date('d.m.Y',strtotime($item['taken_on']))) ?> · <?= e($item['format_label']) ?> · <?= (int)$item['question_count'] ?> soru</small>
            </span>
            <strong><?= e(ExamFormat::net((int)$item['quarters'])) ?> net
                <?php if ($item['missing']): ?><small><?= (int)$item['missing'] ?> bölüm eksik</small><?php endif; ?>
            </strong>
        </a></li>
    <?php endforeach; ?>
</ul>
