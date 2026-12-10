<?php
declare(strict_types=1);
use App\Core\Csrf;
?>
<section class="auth-layout">
    <?php $panel = 'register'; require __DIR__ . '/panel.php'; ?>
    <div class="auth-form-column"><div class="auth-form-inner">
    <h1>Kayıt ol</h1>
    <p class="auth-subtitle">Birkaç bilgiyle hesabınızı oluşturun.</p>
    <form method="post" action="<?= e(url('/kayit')) ?>" data-auth-form data-pending="Kaydediliyor…">
        <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
        <div class="auth-field"><label for="full_name">Ad soyad</label>
        <input id="full_name" name="full_name" maxlength="100" autocomplete="name"
            value="<?= e($old['full_name'] ?? '') ?>" aria-describedby="name-error" required>
        <span class="error" id="name-error"><?= e($errors['full_name'] ?? '') ?></span></div>
        <div class="auth-field"><label for="email">E-posta</label>
        <input id="email" name="email" type="email" autocomplete="email"
            value="<?= e($old['email'] ?? '') ?>" aria-describedby="email-error" required>
        <span class="error" id="email-error"><?= e($errors['email'] ?? '') ?></span></div>
        <div class="auth-field"><label for="password">Parola</label>
        <div class="password-control">
        <input id="password" name="password" type="password" minlength="8" autocomplete="new-password"
            aria-describedby="password-error password-hint" required>
        <button type="button" class="password-toggle" aria-controls="password" aria-pressed="false" hidden>Göster</button></div>
        <span class="auth-hint" id="password-hint">En az 8 karakter</span>
        <span class="error" id="password-error"><?= e($errors['password'] ?? '') ?></span></div>
        <fieldset class="auth-field auth-options" id="student_type" aria-describedby="type-error">
            <legend>Öğrenci durumu</legend>
            <div class="radio-segments">
                <label><input type="radio" name="student_type" value="grade12" required <?= ($old['student_type'] ?? '') === 'grade12' ? 'checked' : '' ?>><span>12. sınıf</span></label>
                <label><input type="radio" name="student_type" value="graduate" required <?= ($old['student_type'] ?? '') === 'graduate' ? 'checked' : '' ?>><span>Mezun</span></label>
            </div>
            <span class="error" id="type-error"><?= e($errors['student_type'] ?? '') ?></span>
        </fieldset>
        <button type="submit">Kayıt ol</button>
    </form>
    <p>Zaten hesabınız var mı? <a href="<?= e(url('/giris')) ?>">Giriş yapın</a>.</p>
    </div></div>
</section>
