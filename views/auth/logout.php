<?php declare(strict_types=1); ?>
<section class="auth-layout">
    <?php require __DIR__ . '/panel.php'; ?>
    <div class="auth-form-column"><div class="auth-form-inner">
        <h1>Görüşürüz.</h1>
        <p class="auth-subtitle" role="status">Çıkış yaptınız.</p>
        <a class="entry-button" href="<?= e(url('/giris')) ?>">Yeniden giriş yap</a>
        <p><a href="<?= e(url('/')) ?>">Ana sayfaya dön</a></p>
    </div></div>
</section>
