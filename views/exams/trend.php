<?php
declare(strict_types=1);
use App\Core\ExamFormat;

$values = array_column($points,'quarters');
$height = max(8, max($values)-min($values));
$center = (max($values)+min($values))/2;
$coords = [];
foreach ($values as $i=>$quarters) {
    $coords[] = [50 + $i*100, (int)round(82 - 94 * ($quarters-$center)/$height)];
}
$width = 100*count($points);
?>
<figure class="exam-trend">
    <div class="exam-plot" tabindex="0" role="region" aria-label="Net grafiği, tarihe göre sıralı sonuçlar">
        <svg viewBox="0 0 <?= $width ?> 190" width="<?= $width ?>" height="190" xmlns="http://www.w3.org/2000/svg">
            <title>Son <?= count($points) ?> denemede net değişimi</title>
            <polyline points="<?= e(implode(' ',array_map(fn ($pair)=>implode(',',$pair),$coords))) ?>" fill="none" stroke="currentColor" stroke-width="3"/>
            <?php foreach ($points as $i=>$point):
                [$x,$y] = $coords[$i];
                $net = ExamFormat::net((int)$point['quarters']);
                $dateLabel = date('d.m.Y',strtotime($point['taken_on']));
            ?>
                <a href="<?= e(url('/denemeler/sonuc?id='.$point['id'])) ?>" aria-label="<?= e($point['name'].' · '.$dateLabel.' · '.$net.' net') ?>">
                    <title><?= e($point['name'].' · '.$dateLabel) ?></title>
                    <rect x="<?= $x-49 ?>" y="0" width="98" height="190" fill="transparent"/>
                    <circle cx="<?= $x ?>" cy="<?= $y ?>" r="6"/>
                    <text x="<?= $x ?>" y="<?= $y-15 ?>" text-anchor="middle"><?= e($net) ?></text>
                    <text x="<?= $x ?>" y="176" text-anchor="middle"><?= e(substr($dateLabel,0,5)) ?></text>
                </a>
            <?php endforeach; ?>
        </svg>
    </div>
    <figcaption>Son <?= count($points) ?> deneme · Ayrıntılar için bir sonuç seç.</figcaption>
</figure>
