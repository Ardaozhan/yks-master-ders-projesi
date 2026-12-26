<?php
declare(strict_types=1);
use App\Core\LearningEntry;
?>
<dialog class="journal" id="quick" aria-labelledby="quick-title">
    <div class="line">
        <h2 id="quick-title">Çalışma ekle</h2>
        <button type="button" id="close-quick" aria-label="Kapat">×</button>
    </div>
    <p><?= e($when) ?></p>
    <nav aria-label="Çalışma türü" id="types">
        <?php foreach (LearningEntry::LABELS as $code=>$name): ?>
            <a data-kind="<?= e($code) ?>" href="<?= e(url('/gunluk?tur='.$code.'&tarih='.$date)) ?>"><?= e($name) ?></a>
        <?php endforeach; ?>
        <a href="<?= e(url('/denemeler/yeni?tarih='.$date)) ?>">Deneme ↗</a>
    </nav>
    <form method="post" action="<?= e(url('/gunluk')) ?>">
        <input type="hidden" name="_csrf" value="<?= e($token) ?>">
        <input type="hidden" name="request_key" value="<?= bin2hex(random_bytes(16)) ?>">
        <input type="hidden" name="studied_on" value="<?= e($date) ?>">
        <input type="hidden" name="entry_kind" value="questions">
        <input type="hidden" name="topic_id">
        <label hidden>Ders videosunun adı<input name="video_title" required disabled maxlength="200"></label>
        <label>Ders ve konu<span id="optional" hidden> (isteğe bağlı)</span>
            <input name="title" list="topic-list" autocomplete="off" placeholder="Konu seç veya kendi konunu yaz" required maxlength="150">
        </label>
        <datalist id="topic-list">
            <?php foreach ($topics as $id=>$label): ?><option value="<?= e($label) ?>" data-id="<?= (int)$id ?>"></option><?php endforeach; ?>
        </datalist>
        <fieldset>
            <label>Toplam soru sayısı<input type="number" inputmode="numeric" min="1" max="9999" name="question_count" required></label>
            <details id="answers">
                <summary>Doğru, yanlış ve boş ekle</summary>
                <div class="answers">
                    <?php foreach (LearningEntry::RESULTS as $field=>$label): ?>
                        <label><?= $label ?><input type="number" inputmode="numeric" min="0" max="9999" name="<?= e($field) ?>"></label>
                    <?php endforeach; ?>
                </div>
                <p role="status"></p>
            </details>
        </fieldset>
        <button type="submit" class="primary">Kaydet</button>
        <a id="full-entry" href="<?= e(url('/gunluk?tur=questions&tarih='.$date)) ?>">Ayrıntılı kayıt aç →</a>
    </form>
</dialog>
<noscript>
    <?php foreach (LearningEntry::LABELS as $code=>$name): ?>
        <a href="<?= e(url('/gunluk?tur='.$code.'&tarih='.$date)) ?>"><?= e($name) ?> ekle</a>
    <?php endforeach; ?>
    <a href="<?= e(url('/denemeler/yeni?tarih='.$date)) ?>">Deneme ekle</a>
</noscript>
