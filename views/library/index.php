<?php
declare(strict_types=1);
use App\Core\Csrf;
use App\Repositories\LibraryRepository;
$token = Csrf::token();
?>
<section class="journal library">
    <div class="line page-heading">
        <h1>Kitaplığım</h1>
        <a href="<?= e(url('/kitaplik/kaynak')) ?>" class="button">Kaynak ekle</a>
    </div>
    <nav class="segments" aria-label="Kitaplık görünümü">
        <a href="<?= e(url('/kitaplik')) ?>" <?= !$archived ? 'aria-current="page"' : '' ?>>Kaynaklarım</a>
        <a href="<?= e(url('/kitaplik?arsiv=1')) ?>" <?= $archived ? 'aria-current="page"' : '' ?>>Arşiv</a>
    </nav>
    <?php if (!$items): ?>
        <div class="shelf-empty">
            <h2><?= $archived ? 'Arşivin boş' : 'En son nerede kalmıştın?' ?></h2>
            <p><?= $archived ? 'Arşivlediğin kaynakları buradan geri alabilirsin.' : 'Kitabını, test setini veya video serisini ekle. Kaldığın yeri işaretle ve çalışmalarını kaynağınla ilişkilendir.' ?></p>
        </div>
    <?php endif; ?>
    <?php foreach ($items as $resource):
        $id = (int) $resource['id'];
        $unit = LibraryRepository::UNITS[$resource['unit']];
        $completed = (int) $resource['completed_units'];
        $total = (int) $resource['total_units'];
        $name = $resource['name'];
        $kind = $resource['kind'] === 'videos' ? 'video' : 'questions';
    ?>
        <article class="resource-row" id="resource-<?= $id ?>">
            <div>
                <p class="resource-type"><?= e(LibraryRepository::KINDS[$resource['kind']]) ?><?= $resource['edition'] !== '' ? ' · '.e($resource['edition']) : '' ?></p>
                <h2><?= e($name) ?></h2>
                <?php if ($resource['topic_id']): ?>
                    <p><?= e($resource['exam_type'].' · '.$resource['subject_name'].' · '.$resource['topic_name']) ?></p>
                <?php endif; ?>
                <?php if ($resource['private_note'] !== ''): ?>
                    <details><summary>Özel notum</summary><p class="resource-note"><?= e($resource['private_note']) ?></p></details>
                <?php endif; ?>
                <div class="resource-actions">
                    <?php if (!$archived): ?>
                        <a href="<?= e(url('/gunluk?tur='.$kind.'&kaynak='.$id)) ?>"><?= $kind === 'video' ? 'Video kaydet' : 'Soru kaydet' ?></a>
                        <a href="<?= e(url('/kitaplik/kaynak?id='.$id)) ?>">Düzenle</a>
                    <?php endif; ?>
                    <?php if ($resource['entries']): ?>
                        <a href="<?= e(url('/gecmis?kaynak='.$id)) ?>"><?= (int) $resource['entries'] ?> günlük kaydı</a>
                    <?php endif; ?>
                    <?php if ($resource['link']): ?>
                        <a href="<?= e($resource['link']) ?>" target="_blank" rel="noopener noreferrer">Bağlantıyı aç</a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="shelf-progress">
                <strong><?= $completed ?><?= $total ? ' / '.$total : '' ?> <?= e($unit) ?></strong>
                <?php if ($total): ?>
                    <progress aria-label="<?= e($name) ?> ilerlemesi" value="<?= $completed ?>" max="<?= $total ?>"></progress>
                    <p><?= $completed === $total ? 'Tamamlandı' : ($total - $completed).' '.e($unit).' kaldı' ?></p>
                <?php endif; ?>
                <?php if (!$archived): ?>
                    <form action="<?= e(url('/kitaplik/guncelle')) ?>" method="post" class="shelf-update">
                        <input type="hidden" name="_csrf" value="<?= e($token) ?>">
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <label>Tamamlanan <?= e($unit) ?>
                            <input type="number" name="completed_units" aria-label="<?= e($name.' tamamlanan '.$unit) ?>" min="0" max="<?= $total ?: 999999 ?>" value="<?= $completed ?>" required inputmode="numeric">
                        </label>
                        <button name="action" value="progress">Güncelle</button>
                    </form>
                <?php endif; ?>
                <form action="<?= e(url('/kitaplik/guncelle')) ?>" method="post">
                    <input type="hidden" name="_csrf" value="<?= e($token) ?>">
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <button class="secondary" name="action" value="<?= $archived ? 'restore' : 'archive' ?>"><?= $archived ? 'Kitaplığa geri al' : 'Arşivle' ?></button>
                </form>
                <?php if ($archived): ?>
                <details><summary>Kaynağı sil</summary>
                    <p>İlerleme ve özel not kalıcı olarak silinir. Günlük kayıtların korunur.</p>
                    <form action="<?= e(url('/kitaplik/guncelle')) ?>" method="post">
                        <input type="hidden" name="_csrf" value="<?= e($token) ?>">
                        <input type="hidden" name="id" value="<?= $id ?>">
                        <input type="hidden" name="action" value="delete">
                        <button class="danger" name="confirm" value="yes">Kalıcı olarak sil</button>
                    </form>
                </details>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</section>
