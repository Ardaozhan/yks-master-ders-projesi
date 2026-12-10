<?php
declare(strict_types=1);
use App\Core\Csrf;
?>
<section class="auth-layout">
    <?php $panel = 'login'; require __DIR__ . '/panel.php'; ?>
    <div class="auth-form-column"><div class="auth-form-inner">
    <h1>Giriş yap</h1>
    <p class="auth-subtitle">Hesabınıza giriş yapın.</p>
    <?php if (isset($errors['general'])): ?>
        <p class="error" role="alert"><?= e($errors['general']) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= e(url('/giris')) ?>" data-auth-form data-pending="Giriş yapılıyor…">
        <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
        <div class="auth-field"><label for="email">E-posta</label>
        <input id="email" name="email" type="email" autocomplete="email"
            value="<?= e($old['email'] ?? '') ?>" aria-describedby="email-error" required>
        <span class="error" id="email-error"><?= e($errors['email'] ?? '') ?></span></div>
        <div class="auth-field"><label for="password">Parola</label>
        <div class="password-control">
        <input id="password" name="password" type="password" autocomplete="current-password" aria-describedby="login-password-error" required>
        <button type="button" class="password-toggle" aria-controls="password" aria-pressed="false" hidden>Göster</button></div>
        <span class="error" id="login-password-error"><?= e($errors['password'] ?? '') ?></span></div>
        <button type="submit">Giriş yap</button>
    </form>
    <p>Hesabınız yok mu? <a href="<?= e(url('/kayit')) ?>">Kayıt olun</a>.</p>
    </div></div>
</section>
