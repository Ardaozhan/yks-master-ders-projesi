<form method="post" action="<?= e(url('/yonetim/durum')) ?>">
    <input type="hidden" name="_csrf" value="<?= e($token) ?>">
    <input type="hidden" name="type" value="<?= e($kind) ?>">
    <input type="hidden" name="id" value="<?= e((string) $item['id']) ?>">
    <button class="btn <?= $item['is_active'] ? 'btn-danger danger' : 'btn-secondary secondary' ?>">
        <?= $item['is_active'] ? 'Pasifleştir' : 'Aktifleştir' ?>
    </button>
    <?php if ($item['is_active']): ?><small>Geçmiş planlar korunur</small><?php endif; ?>
</form>
