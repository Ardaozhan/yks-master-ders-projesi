<?php declare(strict_types=1); ?>
<div class="page-heading"><h1>Katalog</h1></div>
<p>Bu liste çalışma takibi içindir. Katalogda bulamadığın konuyu <a href="<?= e(url('/gunluk?tur=topic')) ?>">günlüğüne kendi başlığınla ekleyebilirsin</a>.</p>
<nav class="tabs segments" aria-label="Sınav türü">
    <a <?= $type === 'TYT' ? 'aria-current="page"' : '' ?> href="<?= e(url('/katalog?tur=TYT')) ?>">TYT</a>
    <a <?= $type === 'AYT' ? 'aria-current="page"' : '' ?> href="<?= e(url('/katalog?tur=AYT')) ?>">AYT</a>
</nav>
<form method="get" action="<?= e(url('/katalog')) ?>" class="toolbar">
    <input type="hidden" name="tur" value="<?= e($type) ?>">
    <div class="field">
    <label for="q">Ders veya konu ara</label>
        <input id="q" name="q" value="<?= e($q) ?>">
    </div>
    <button>Ara</button>
</form>
<div class="catalog">
    <section>
        <h2>Dersler</h2>
        <?php if (!$subjects): ?>
            <div class="empty-state"><p>Sonuç bulunamadı.</p><a class="button" href="<?= e(url('/katalog?tur=' . $type)) ?>">Filtreyi temizle</a></div>
        <?php else: ?>
            <ul class="subject-list">
                <?php foreach ($subjects as $subject): ?>
                    <li>
                        <a <?= $id === (int) $subject['id'] ? 'aria-current="page"' : '' ?>
                            href="<?= e(url('/katalog?' . http_build_query([
                                'tur' => $type, 'ders' => $subject['id'], 'q' => $q
                            ]))) ?>"><?= e($subject['name']) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
    <section>
        <h2>Konular</h2>
        <?php if (!$id): ?>
            <div class="empty-state"><p>Konuları görmek için bir ders seçin.</p></div>
        <?php elseif (!$topics): ?>
            <div class="empty-state"><p>Sonuç bulunamadı.</p><a class="button" href="<?= e(url('/katalog?tur=' . $type)) ?>">Filtreyi temizle</a></div>
        <?php else: ?>
            <ul>
                <?php foreach ($topics as $topic): ?>
                    <li><a href="<?= e(url('/gunluk?tur=questions&konu='.$topic['id'])) ?>"><?= e($topic['name']) ?> · Soru ekle</a></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
