<?php
declare(strict_types=1);
use App\Core\Csrf;

$videos = $report['videos'];
$matched = array_filter($videos,static fn ($video)=>$video['practice']!==null);
$overdue = $report['overdue'];
$token = Csrf::token();
?>
<section class="practice-review">
    <h2>Video sonrası pratik</h2>
    <?php if (!$current['video']): ?>
        <p>Bu dönemde video kaydı yok.</p>
    <?php else: ?>
        <p><a href="<?= e($history('video')) ?>"><?= $current['video'] ?> video kaydı</a>
            <?php if ($report['unlinked']): ?> · <?= $report['unlinked'] ?> videoda katalog konusu seçilmediği için eşleştirme yapılamadı.<?php endif; ?>
        </p>
        <?php if ($videos): ?>
            <p><?= count($videos) ?> konunun <?= count($matched) ?> tanesinde son videoyla aynı gün veya sonrasında soru kaydı var.</p>
            <details>
                <summary>Konu eşleşmelerini incele</summary>
                <?php foreach ($videos as $video):
                    $set = $video['practice'];
                ?>
                    <div class="match-row">
                        <a href="<?= e(url('/gunluk?id='.$video['id'])) ?>"><?= e($video['topic_name']) ?> · <?= e($video['video_title']) ?> · <?= $formatDay($video['studied_on']) ?></a>
                        <?php if ($set): ?>
                            <a href="<?= e(url('/gunluk?id='.$set['id'])) ?>"><?= $set['question_count'] ?> soru · <?= $formatDay($set['studied_on']) ?>
                                <?= $set['studied_on']===$video['studied_on'] ? ' · Aynı gün, sıra bilinmiyor' : ' · Videodan sonra' ?></a>
                        <?php else: ?><span>Bu tarihten itibaren soru kaydı yok.</span><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </details>
        <?php endif; ?>
    <?php endif; ?>
</section>
<section id="oneriler">
    <div class="line"><h2>Öneriler</h2><a href="<?= e(url('/yanlislar?durum=due')) ?>">Bugün ve önceki tekrarlar →</a></div>
    <p>Tekrar tarihi geçen soru sayısı <b><?= count($overdue) ?></b>. Bu sayı seçtiğin dönemden bağımsızdır.</p>
    <?php if ($error): ?><p role="alert" class="error"><?= e($error) ?></p><?php endif; ?>
    <?php if (!$report['suggestions']['active']): ?><p>Şu anda açık öneri yok.</p><?php endif; ?>
    <?php foreach ($report['suggestions'] as $state=>$items):
        $hidden = $state==='hidden';
        if (!$items) continue;
    ?>
        <?php if ($hidden): ?><details><summary>Gizlenen öneriler (<?= count($items) ?>)</summary><?php endif; ?>
        <?php foreach ($items as $key=>$item): ?>
            <article class="growth-suggestion">
                <div>
                    <?php if ($item['type']==='review'): ?>
                        <h3><?= e($item['topic_label']) ?> · <?= e($item['question']) ?></h3>
                        <p>Bu soru için seçtiğin <?= $formatDay($item['review_on']) ?> tekrar tarihi geçti.</p>
                        <a href="<?= e(url('/yanlislar/detay?id='.$item['id'])) ?>">Soruyu ve çözümleri aç →</a>
                    <?php else: ?>
                        <h3><?= e($item['exam_type'].' · '.$item['subject_name'].' · '.$item['topic_name']) ?></h3>
                        <p><a href="<?= e(url('/gunluk?id='.$item['id'])) ?>"><?= e($item['video_title']) ?></a>
                            videosunu <?= $formatDay($item['studied_on']) ?> günü kaydettin. O günden bu yana aynı konuda soru kaydı görünmüyor.</p>
                        <a href="<?= e(url('/gunluk?tur=questions&konu='.$item['topic_id'])) ?>">Soru çözdüysen kaydet →</a>
                    <?php endif; ?>
                    <?php if ($hidden): ?><p><?= $item['hidden_until'] ? 'Yarına kadar ertelendi.' : 'Kapatıldı.' ?></p><?php endif; ?>
                </div>
                <form action="<?= e(url('/gelisim/oneri#oneriler')) ?>" method="post">
                    <input type="hidden" name="_csrf" value="<?= e($token) ?>">
                    <input type="hidden" name="gun" value="<?= $days ?>">
                    <input type="hidden" name="suggestion" value="<?= e($key) ?>">
                    <input type="hidden" name="version" value="<?= e($item['version']) ?>">
                    <?php if ($hidden): ?>
                        <button name="decision" value="restore">Geri al</button>
                    <?php else: ?>
                        <button name="decision" value="tomorrow">Yarın göster</button>
                        <button name="decision" value="dismiss" class="secondary">Kapat</button>
                    <?php endif; ?>
                </form>
            </article>
        <?php endforeach; ?>
        <?php if ($hidden): ?></details><?php endif; ?>
    <?php endforeach; ?>
    <p>Öneriyi gizlemek tekrar tarihini ve çalışma kayıtlarını değiştirmez.</p>
</section>
