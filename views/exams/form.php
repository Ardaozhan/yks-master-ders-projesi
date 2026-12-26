<?php
declare(strict_types=1);
use App\Core\{Csrf, ExamFormat, LearningEntry};
?>
<section class="journal exams">
    <div class="line page-heading"><h1><?= e($title) ?></h1><a href="<?= e(url('/denemeler')) ?>">Denemelerim</a></div>
    <?php if (!$exam): ?>
    <form method="get" class="exam-switch" action="<?= e(url('/denemeler/yeni')) ?>">
        <input type="hidden" name="tarih" value="<?= e($values['taken_on'] ?? '') ?>">
        <label for="format">Deneme türü</label>
        <div class="exam-picker">
            <select name="tip" id="format">
                <?php foreach (ExamFormat::formats() as $group=>$choices): ?>
                <optgroup label="<?= e($group) ?>">
                    <?php foreach ($choices as $id=>$label): ?>
                        <option value="<?= e($id) ?>" <?= $id === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </optgroup>
                <?php endforeach; ?>
            </select>
            <button>Türü seç</button>
        </div>
    </form>
    <?php endif; ?>
    <?php if ($errors): ?>
        <div role="alert" class="error"><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></div>
    <?php endif; ?>
    <form method="post" class="exam-entry" action="<?= e(url('/denemeler/kaydet')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
        <input type="hidden" name="request_key" value="<?= e($key) ?>">
        <input type="hidden" name="tip" value="<?= e($code) ?>">
        <?php if ($exam): ?>
            <input type="hidden" name="id" value="<?= (int)$exam['id'] ?>">
            <input type="hidden" name="revision" value="<?= (int)($values['revision'] ?? 0) ?>">
        <?php endif; ?>
        <div class="exam-grid">
            <section>
                <h2><?= e($format['label']) ?></h2>
                <label for="exam-name">Deneme adı</label>
                <input name="name" id="exam-name" maxlength="140" required value="<?= e($values['name'] ?? '') ?>" placeholder="Örneğin Türkiye Geneli 3">
                <label for="publisher">Yayın (isteğe bağlı)</label>
                <input name="publisher" id="publisher" maxlength="120" value="<?= e($values['publisher'] ?? '') ?>">
                <label for="taken-on">Çözdüğün tarih</label>
                <input type="date" id="taken-on" name="taken_on" min="1000-01-01" max="<?= date('Y-m-d') ?>" required value="<?= e($values['taken_on'] ?? '') ?>">
                <?php if ($format['branch']): ?>
                    <label for="exam-length">Soru sayısı</label>
                    <input type="number" id="exam-length" name="question_count" min="1" max="999" required inputmode="numeric" value="<?= e($values['question_count'] ?? '') ?>">
                <?php endif; ?>
                <details <?= !empty($values['note']) ? 'open' : '' ?>>
                    <summary>Not ekle</summary>
                    <label for="exam-note" class="visually-hidden">Deneme notu</label>
                    <textarea id="exam-note" name="note" maxlength="500" placeholder="Seni en çok ne zorladı?"><?= e($values['note'] ?? '') ?></textarea>
                </details>
            </section>
            <section>
                <h2>Sonuçların</h2>
                <p id="score-help">Doğru ve yanlış sayısını gir. Boş sayısını yazmazsan kalan sorular boş sayılır.<?= $format['branch'] ? '' : ' Henüz kontrol etmediğin bölümü tamamen boş bırak.' ?></p>
                <?php foreach ($format['sections'] as $id=>[$label,$length]): ?>
                <fieldset class="score-row" data-count="<?= $length ?>" aria-describedby="score-help">
                    <legend><?= e($label) ?><?= $format['branch'] ? '' : ' · '.$length.' soru' ?></legend>
                    <div class="answer-fields">
                    <?php foreach (LearningEntry::RESULTS as $field=>$name): ?>
                        <label><?= $name ?>
                            <input type="number" inputmode="numeric" name="sections[<?= e($id) ?>][<?= e($field) ?>]"
                                min="0" max="<?= $format['branch'] ? 999 : $length ?>" data-answer="<?= e($field) ?>"
                                value="<?= e($values['sections'][$id][$field] ?? '') ?>"
                                <?= isset($errors[$id]) ? 'aria-invalid="true"' : '' ?>>
                        </label>
                    <?php endforeach; ?>
                    </div>
                    <output class="score-feedback"></output>
                </fieldset>
                <?php endforeach; ?>
                <p class="score-total" role="status" hidden></p>
                <button type="submit"><?= $exam ? 'Değişiklikleri kaydet' : 'Denemeyi kaydet' ?></button>
                <a href="<?= e(url($exam ? '/denemeler/sonuc?id='.$exam['id'] : '/denemeler')) ?>">Vazgeç</a>
            </section>
        </div>
    </form>
    <p class="exam-note">YKS <?= ExamFormat::YEAR ?> düzeni · Net = doğru − yanlış ÷ 4. Deneme soruları günlük pratik hedeflerine eklenmez.</p>
</section>
