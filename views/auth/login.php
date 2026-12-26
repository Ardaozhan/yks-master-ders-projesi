<?php
declare(strict_types=1);
use App\Core\Csrf;
$institution = $view === 'auth/institution';
?>
<section class="auth-layout login-layout">
    <canvas class="login-mascot" width="480" height="480" aria-hidden="true"
        data-mascot="<?= e(asset('/assets/js/mascot.min.js')) ?>"></canvas>
    <div class="auth-form-column"><div class="auth-form-inner">
    <h1><?= $institution ? 'Kurum girişi' : 'Öğrenci girişi' ?></h1>
    <?php if ($institution): ?><p>Okulunuzun tanımladığı danışman hesabıyla sınıflarınızı takip edin.</p><?php endif; ?>
    <?php if ($message = \App\Core\Session::pull('message')): ?>
        <p class="notice" role="status"><?= e($message) ?></p>
    <?php endif; ?>
    <?php if (isset($errors['general'])): ?>
        <p class="error" role="alert"><?= e($errors['general']) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= e(url($institution ? '/kurum' : '/giris')) ?>" data-auth-form data-pending="Giriş yapılıyor…">
        <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
        <div class="auth-field"><label for="email">E-posta</label>
        <input id="email" name="email" type="email" autocomplete="email" placeholder="ornek@eposta.com"
            value="<?= e($old['email'] ?? '') ?>" aria-describedby="email-error" required>
        <span class="error" id="email-error"><?= e($errors['email'] ?? '') ?></span></div>
        <div class="auth-field"><label for="password">Parola</label>
        <div class="password-control">
        <input id="password" name="password" type="password" autocomplete="current-password" aria-describedby="login-password-error" required>
        <button type="button" class="password-toggle" aria-controls="password" aria-pressed="false" hidden>Göster</button></div>
        <span class="error" id="login-password-error"><?= e($errors['password'] ?? '') ?></span></div>
        <button type="submit">Giriş yap</button>
    </form>
    <?php if ($institution): ?>
        <p><a href="<?= e(url('/kurum/ornek')) ?>">Örnek sınıfı incele</a></p>
        <p>Hesap veya parola için kurum yetkilinize başvurun.</p>
        <p><a href="<?= e(url('/giris')) ?>">Öğrenci girişine geç</a></p>
    <?php else: ?>
        <div class="login-help">
            <a href="<?= e(url('/parola-yenile')) ?>">Parolamı unuttum</a>
            <a href="<?= e(url('/kurum')) ?>">Kurum girişi →</a>
        </div>
    <?php endif; ?>
    </div></div>
</section>
