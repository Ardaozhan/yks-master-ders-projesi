<?php
declare(strict_types=1);
use App\Core\{Csrf,Mistake,QuestionImage};

$action = $item ? '/yanlislar/duzenle' : '/yanlislar/yeni';
$back = $item ? '/yanlislar/detay?id='.$item['id'] : '/yanlislar';
$sections = [];
foreach ($sources as $source) {
    $section = $source['section_code'];
    $sections[$section] ??= array_keys(array_filter($topics,fn ($name)=>Mistake::matches($section,$name)));
}
?>
<section class="journal notebook">
    <div class="line page-heading"><h1><?= e($title) ?></h1><a href="<?= e(url($back)) ?>">Geri dön</a></div>
    <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?>
        <?php if ($item): ?><a href="<?= e(url('/yanlislar/duzenle?id='.$item['id'])) ?>">Güncel kaydı aç</a><?php endif; ?>
    </p><?php endif; ?>
    <form class="mistake-entry" method="post" enctype="multipart/form-data" action="<?= e(url($action)) ?>">
        <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
        <input type="hidden" name="request_key" value="<?= e($key) ?>">
        <?php if ($item): ?>
            <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
            <input type="hidden" name="revision" value="<?= (int)($values['revision'] ?? 0) ?>">
        <?php endif; ?>
        <div class="notebook-columns">
            <section>
                <h2>Soruyu tanı</h2>
                <?php if ($sources): ?>
                    <label for="source">Deneme ve bölüm (isteğe bağlı)</label>
                    <select id="source" name="source">
                        <option value="">Denemeye bağlı değil</option>
                        <?php foreach ($sources as $id=>$row): ?>
                            <option value="<?= e($id) ?>" data-section="<?= e($row['section_code']) ?>" <?= ($values['source'] ?? '')===$id ? 'selected' : '' ?>><?= e($row['source_label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <label for="mistake-topic">Konu</label>
                <select id="mistake-topic" name="topic_id" data-sections="<?= e(json_encode($sections)) ?>">
                    <option value="">Konuyu kendim yazacağım</option>
                    <?php foreach ($topics as $id=>$label): ?>
                        <option value="<?= (int)$id ?>" <?= (string)($values['topic_id'] ?? '')===(string)$id ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <div id="own-topic">
                    <label for="custom-topic">Listede seçmediysen konuyu yaz</label>
                    <input id="custom-topic" name="custom_topic" value="<?= e($values['custom_topic'] ?? '') ?>" maxlength="150" placeholder="Örneğin Yaş problemleri">
                </div>
                <label for="question">Soru başlığı veya numarası</label>
                <input id="question" name="question" value="<?= e($values['question'] ?? '') ?>" maxlength="180" placeholder="Örneğin Test 5, soru 12" required>
                <label for="photo">Soru fotoğrafı (isteğe bağlı)</label>
                <input type="hidden" name="MAX_FILE_SIZE" value="<?= QuestionImage::MAX_BYTES ?>">
                <input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp" aria-describedby="photo-hint">
                <p id="photo-hint">Sadece hesabından açılır. JPG, PNG veya WebP · En fazla 6 MB, 16 megapiksel ve 6000 piksel kenar.</p>
                <?php if ($item && $item['has_image']): ?>
                    <a href="<?= e(url('/yanlislar/gorsel?id='.$item['id'])) ?>" target="_blank" rel="noopener">Mevcut fotoğrafı aç</a>
                    <label class="choice"><input type="checkbox" name="remove_photo" value="yes"> Mevcut fotoğrafı kaldır</label>
                <?php endif; ?>
            </section>
            <section>
                <h2>Nerede takıldın?</h2>
                <fieldset class="result-options"><legend>İlk sonuç</legend>
                    <?php foreach (['wrong','blank'] as $code): ?>
                        <label><input type="radio" name="original_result" value="<?= $code ?>" <?= ($values['original_result'] ?? 'wrong')===$code ? 'checked' : '' ?> required><?= Mistake::RESULTS[$code] ?></label>
                    <?php endforeach; ?>
                </fieldset>
                <label for="reason">Hata nedeni</label>
                <select name="reason" id="reason" required>
                    <option value="">Neden seç</option>
                    <?php foreach (Mistake::REASONS as $code=>$name): ?>
                        <option value="<?= $code ?>" <?= ($values['reason'] ?? '')===$code ? 'selected' : '' ?>><?= $name ?></option>
                    <?php endforeach; ?>
                </select>
                <label for="note">Çözüm notum</label>
                <textarea name="note" id="note" maxlength="1000" placeholder="Bir dahaki sefere neye dikkat edeceksin?"><?= e($values['note'] ?? '') ?></textarea>
                <label for="review">Tekrar tarihi (isteğe bağlı)</label>
                <input type="date" name="review_on" id="review" min="<?= e(min(date('Y-m-d'),$item['review_on'] ?? date('Y-m-d'))) ?>" max="9999-12-31" value="<?= e($values['review_on'] ?? '') ?>">
                <p>Tarihi geldiğinde soruyu Bugün sayfasında bulabilirsin.</p>
                <button><?= $item ? 'Değişiklikleri kaydet' : 'Deftere ekle' ?></button>
                <a href="<?= e(url($back)) ?>">Vazgeç</a>
            </section>
        </div>
    </form>
</section>
