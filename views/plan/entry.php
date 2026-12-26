<?php
declare(strict_types=1);
use App\Core\{Csrf, LearningEntry};
$selected = $values['topic_id'] ?? '';
$day = $values['studied_on'] ?? '';
$back = LearningEntry::validDay($day) ? $day : date('Y-m-d');
$hasResult = isset($errors['results']) || array_filter(array_intersect_key($values, LearningEntry::RESULTS), 'strlen');
$extra = !empty($values['actual_minutes']) || !empty($values['note']) || isset($errors['note']) || isset($errors['actual_minutes']);
?>
<section class="journal compact-form learning-form" data-kind="<?= e($kind) ?>">
    <h1><?= e($title) ?></h1>
    <?php if ($errors): ?>
        <div role="alert" class="error" tabindex="-1" autofocus>
            <?php foreach (array_unique($errors) as $message): ?><p><?= e($message) ?></p><?php endforeach; ?>
            <?php if ($record && isset($errors['request'])): ?>
                <a href="<?= e(url('/gunluk?id='.(int)$record['id'])) ?>">Güncel kaydı aç</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('/gunluk')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
        <input type="hidden" name="request_key" value="<?= e($key) ?>">
        <input type="hidden" name="entry_kind" value="<?= e($kind) ?>">
        <?php if ($record): ?><input type="hidden" name="id" value="<?= (int) $record['id'] ?>">
            <input type="hidden" name="revision" value="<?= (int)($values['revision'] ?? $record['revision']) ?>"><?php endif; ?>
        <?php if ($resources): ?>
        <label for="library-resource">Kitaplığımdan seç</label>
        <select id="library-resource" name="resource_id">
            <option value="">Kaynağa bağlama</option>
            <?php foreach ($resources as $id=>$book): ?>
                <option value="<?= (int) $id ?>" data-topic="<?= (int) $book['topic_id'] ?>"
                    <?= (int) ($values['resource_id'] ?? 0) === (int) $id ? 'selected' : '' ?>><?= e(trim($book['name'].' '.$book['edition']).($book['archived'] ? ' (arşiv)' : '')) ?></option>
            <?php endforeach; ?>
        </select>
        <?php endif; ?>
        <?php if ($recent): ?>
            <nav class="recent-topics" aria-label="Son çalıştığım konular">
                <strong>Son konulardan seç</strong>
                <?php foreach ($recent as $recentId): ?>
                    <?php if (isset($options[$recentId])): ?>
                        <a href="<?= e(url('/gunluk?'.http_build_query(['tur'=>$kind,'konu'=>$recentId,'tarih'=>$back,'kaynak'=>$values['resource_id'] ?: null]))) ?>" data-recent-topic="<?= (int)$recentId ?>"><?= e($options[$recentId]) ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
        <label for="topic">Ders ve konu<?= $kind === 'video' ? ' (isteğe bağlı)' : '' ?></label>
        <select id="topic" name="topic_id" aria-describedby="topic-help">
            <option value="">Konu seç</option>
            <option value="custom" <?= $selected === 'custom' || (!$selected && !empty($values['title'])) ? 'selected' : '' ?>>Kendi konumu yazacağım</option>
            <?php foreach ($options as $id=>$label): ?>
                <option value="<?= (int) $id ?>" <?= (string) $selected === (string) $id ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <div id="topic-help">
            <label for="custom-topic">Listede yoksa konu adını yaz</label>
            <input id="custom-topic" name="title" maxlength="150" value="<?= e($values['title'] ?? '') ?>">
        </div>
        <?php if ($kind === 'questions'): ?>
            <label for="question-count">Toplam soru sayısı</label>
            <input type="number" id="question-count" name="question_count" min="1" max="9999" inputmode="numeric" required
                value="<?= e($values['question_count'] ?? '') ?>" aria-describedby="count-help">
            <small id="count-help">Boş bıraktığın sorular dahil.</small>
            <?php if (!$record): ?>
                <div class="quick-count" role="group" aria-label="Soru sayısını seç" hidden>
                    <?php foreach ([10,20,30,40] as $amount): ?>
                        <button class="secondary" type="button" data-amount="<?= $amount ?>" aria-pressed="false"><?= $amount ?></button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <details class="entry-results" <?= $hasResult ? 'open' : '' ?>>
                <summary>Doğru, yanlış ve boş ekle</summary>
                <div class="answer-fields">
                <?php foreach (LearningEntry::RESULTS as $field=>$label): ?>
                    <label><?= $label ?>
                        <input type="number" inputmode="numeric" min="0" max="9999" name="<?= e($field) ?>" value="<?= e($values[$field] ?? '') ?>">
                    </label>
                <?php endforeach; ?>
                </div>
                <p class="answer-feedback" role="status"></p>
            </details>
        <?php elseif ($kind === 'video'): ?>
            <label for="video-title">Hangi videoyu izledin?</label>
            <input id="video-title" name="video_title" maxlength="200" required value="<?= e($values['video_title'] ?? '') ?>">
            <label for="teacher">Öğretmen veya kanal (isteğe bağlı)</label>
            <input id="teacher" name="teacher" maxlength="100" value="<?= e($values['teacher'] ?? '') ?>">
            <label for="video-url">Video bağlantısı (isteğe bağlı)</label>
            <input id="video-url" type="url" name="video_url" maxlength="1000" value="<?= e($values['video_url'] ?? '') ?>">
        <?php endif; ?>
        <label for="resource"><?= $kind === 'questions' ? 'Kitap veya test' : 'Kaynak' ?> (isteğe bağlı)</label>
        <input id="resource" name="resource" maxlength="150" value="<?= e($values['resource'] ?? '') ?>">
        <label for="day">Çalışma tarihi</label>
        <input id="day" type="date" name="studied_on" min="1000-01-01" max="<?= date('Y-m-d') ?>" value="<?= e($day) ?>" required>
        <details <?= $extra ? 'open' : '' ?>>
            <summary>Not veya süre ekle</summary>
            <label for="entry-note">Notun</label>
            <textarea id="entry-note" name="note" maxlength="255"><?= e($values['note'] ?? '') ?></textarea>
            <label for="minutes">Süre (dakika)</label>
            <input id="minutes" type="number" name="actual_minutes" inputmode="numeric" min="1" max="600" value="<?= e($values['actual_minutes'] ?? '') ?>">
        </details>
        <button type="submit">Kaydet</button>
        <a href="<?= e(url('/bugun?tarih='.$back)) ?>">Vazgeç</a>
    </form>
    <?php if ($record): ?>
    <details>
        <summary>Kaydı sil</summary>
        <form method="post" action="<?= e(url('/gunluk')) ?>">
            <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
            <input type="hidden" name="id" value="<?= (int) $record['id'] ?>">
            <input type="hidden" name="revision" value="<?= (int)($values['revision'] ?? $record['revision']) ?>">
            <p>Bu kayıt ve içindeki notlar kalıcı olarak silinecek.</p>
            <button class="danger" name="remove" value="yes">Silme işlemini onayla</button>
        </form>
    </details>
    <?php endif; ?>
</section>
