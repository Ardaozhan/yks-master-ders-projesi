<?php
declare(strict_types=1);
use App\Core\{Csrf,Mistake};

$id = (int)$item['id'];
$photo = url('/yanlislar/gorsel?id='.$id);
$formatDay = static fn ($date)=>date('d.m.Y',strtotime($date));
?>
<section class="journal notebook">
    <div class="line page-heading">
        <a href="<?= e(url('/yanlislar')) ?>">← Yanlış defterim</a>
        <a href="<?= e(url('/yanlislar/duzenle?id='.$id)) ?>">Soruyu düzenle</a>
    </div>
    <p><?= e($item['topic_label']) ?></p>
    <h1><?= e($item['question']) ?></h1>
    <?php if ($item['exam_id']): ?>
        <a href="<?= e(url('/denemeler/sonuc?id='.$item['exam_id'])) ?>"><?= e($item['source_label']) ?></a>
    <?php elseif ($item['source_label']): ?>
        <p><?= e($item['source_label']) ?> · Deneme silindi</p>
    <?php endif; ?>
    <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?> <a href="<?= e(url('/yanlislar/detay?id='.$id)) ?>">Güncel kaydı aç</a></p><?php endif; ?>
    <div class="notebook-columns review">
        <section>
            <?php if ($item['has_image']): ?>
                <a href="<?= e($photo) ?>" target="_blank" rel="noopener">
                    <img class="question-image" src="<?= e($photo) ?>" alt="<?= e('Soru fotoğrafı · '.$item['question']) ?>">
                    Tam boyutta aç ↗
                </a>
            <?php endif; ?>
            <details class="book-history">
                <summary>İlk sonucu ve çözüm notumu göster</summary>
                <p><?= e($formatDay($item['created_at'])) ?> · <?= Mistake::RESULTS[$item['original_result']] ?> · <?= Mistake::REASONS[$item['reason']] ?></p>
                <?php if ($item['note']!==''): ?><p class="book-note"><?= e($item['note']) ?></p><?php endif; ?>
            </details>
            <details class="book-history" <?= $item['history'] ? 'open' : '' ?>>
                <summary>Çözüm geçmişi (<?= count($item['history']) ?>)</summary>
                <?php if (!$item['history']): ?><p>Henüz yeniden çözmedin.</p><?php endif; ?>
                <?php foreach ($item['history'] as $i=>$attempt): ?>
                    <article>
                        <b><?= count($item['history'])-$i ?>. tekrar · <?= Mistake::RESULTS[$attempt['result']] ?></b>
                        <time><?= e(date('d.m.Y H:i',strtotime($attempt['created_at']))) ?></time>
                        <?php if ($attempt['scheduled_for']): ?><p>Planlanan tekrar · <?= e($formatDay($attempt['scheduled_for'])) ?></p><?php endif; ?>
                        <?php if ($attempt['note']!==''): ?>
                            <details><summary>Çözüm notu</summary><p class="book-note"><?= e($attempt['note']) ?></p></details>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </details>
        </section>
        <section>
            <h2>Tekrar çöz</h2>
            <?php if ($item['review_on']): ?><p>Tekrar tarihi · <?= e($formatDay($item['review_on'])) ?></p><?php endif; ?>
            <form method="post" action="<?= e(url('/yanlislar/cozum')) ?>">
                <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
                <input type="hidden" name="request_key" value="<?= e($key) ?>">
                <input type="hidden" name="id" value="<?= $id ?>">
                <input type="hidden" name="revision" value="<?= (int)($values['revision'] ?? $item['revision']) ?>">
                <fieldset class="result-options"><legend>Bu kez nasıl geçti?</legend>
                    <?php foreach (['right','wrong','blank'] as $code): ?>
                        <label><input type="radio" name="result" value="<?= $code ?>" <?= ($values['result'] ?? '')===$code ? 'checked' : '' ?> required><?= Mistake::RESULTS[$code] ?></label>
                    <?php endforeach; ?>
                </fieldset>
                <label for="note">Bu çözümle ilgili notum (isteğe bağlı)</label>
                <textarea name="note" id="note" maxlength="500"><?= e($values['note'] ?? '') ?></textarea>
                <label for="review">Sonraki tekrar (isteğe bağlı)</label>
                <input type="date" id="review" name="review_on" min="<?= date('Y-m-d') ?>" max="9999-12-31" value="<?= e($values['review_on'] ?? '') ?>">
                <p>Tarih seçmezsen soru defterinde kalır, tekrar listenden çıkar.</p>
                <button>Sonucu kaydet</button>
            </form>
        </section>
    </div>
    <?php if ($topic): ?><a href="<?= e(url('/yanlislar?konu='.$topic)) ?>">Aynı konudaki sorular →</a><?php endif; ?>
    <details class="book-history"><summary>Soruyu sil</summary>
        <form method="post" action="<?= e(url('/yanlislar/sil')) ?>">
            <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="revision" value="<?= (int)$item['revision'] ?>">
            <p>Soru, varsa fotoğraf ve tüm çözüm geçmişi kalıcı olarak silinecek.</p>
            <button class="danger" name="confirm" value="yes">Silmeyi onayla</button>
        </form>
    </details>
</section>
