<?php
declare(strict_types=1);
use App\Core\Csrf;
$token = Csrf::token();
$base = '/yonetim?tur=' . rawurlencode($type) . '&q=' . rawurlencode($query);
?>
<h1>Yönetim</h1>
<form method="get" action="<?= e(url('/yonetim')) ?>" class="search">
    <label>Sınav türü <select name="tur"><option <?= $type === 'TYT' ? 'selected' : '' ?>>TYT</option>
        <option <?= $type === 'AYT' ? 'selected' : '' ?>>AYT</option></select></label>
    <label>Ara <input name="q" value="<?= e($query) ?>"></label><button class="btn">Ara</button>
</form>
<div class="catalog">
    <section><h2>Dersler</h2>
        <?php foreach ($subjects as $subject): ?>
            <p><a href="<?= e(url($base . '&sayfa=' . $page . '&ders=' . $subject['id'])) ?>">
                <?= e($subject['name']) ?></a> <?php if (!$subject['is_active']): ?><span class="badge">Pasif</span>
                <?php endif; ?></p>
        <?php endforeach; ?>
        <?php if (!$subjects): ?><div class="empty-state"><p>Ders bulunamadı.</p>
            <a class="button" href="#subject-new">İlk dersi ekle</a></div><?php endif; ?>
        <p>Sayfa <?= $page ?> / <?= $pages ?></p>
        <?php if ($page > 1): ?><a href="<?= e(url($base . '&sayfa=' . ($page - 1))) ?>">Önceki</a><?php endif; ?>
        <?php if ($page < $pages): ?><a href="<?= e(url($base . '&sayfa=' . ($page + 1))) ?>">Sonraki</a><?php endif; ?>
        <?php $item = null; $kind = 'subject'; require __DIR__ . '/form.php'; ?>
    </section>
    <section>
        <?php if ($selected): ?>
            <h2><?= e($selected['name']) ?> konuları</h2>
            <?php $item = $selected; $kind = 'subject'; require __DIR__ . '/form.php'; ?>
            <?php $item = $selected; $kind = 'subject'; require __DIR__ . '/toggle.php'; ?>
            <?php foreach ($topics as $topic): ?>
                <div class="card"><h3><?= e($topic['name']) ?>
                    <?php if (!$topic['is_active']): ?><span class="badge">Pasif</span><?php endif; ?></h3>
                    <?php $item = $topic; $kind = 'topic'; require __DIR__ . '/form.php'; ?>
                    <?php require __DIR__ . '/toggle.php'; ?>
                </div>
            <?php endforeach; ?>
            <?php if (!$topics): ?><div class="empty-state"><p>Bu derste henüz konu yok.</p>
                <a class="button" href="#topic-new">İlk konuyu ekle</a></div><?php endif; ?>
            <?php $item = null; $kind = 'topic'; require __DIR__ . '/form.php'; ?>
        <?php else: ?><div class="empty-state"><p>Konu yönetimi için bir ders seçin.</p></div><?php endif; ?>
    </section>
</div>
