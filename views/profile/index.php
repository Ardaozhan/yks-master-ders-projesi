<?php
declare(strict_types=1);
use App\Core\Csrf;
?>
<div class="account-page journal">
<section>
    <h1>Profil</h1>
    <p>Hesap bilgilerini ve parolanı buradan güncelleyebilirsin.</p>
    <form method="post" action="<?= e(url('/profil')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
        <label for="full_name">Ad soyad</label>
        <input id="full_name" name="full_name" maxlength="100" required aria-describedby="name-error"
            value="<?= e($old['full_name'] ?? $user['full_name']) ?>">
        <span class="error" id="name-error"><?= e($errors['full_name'] ?? '') ?></span>
        <label for="email">E-posta</label>
        <input id="email" value="<?= e($user['email']) ?>" readonly>
        <label for="student_type">Öğrenci durumu</label>
        <select id="student_type" name="student_type" aria-describedby="type-error" required>
            <?php foreach (['grade12' => '12. sınıf', 'graduate' => 'Mezun'] as $value => $label): ?>
                <option value="<?= e($value) ?>"
                    <?= ($old['student_type'] ?? $user['student_type']) === $value ? 'selected' : '' ?>>
                    <?= e($label) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <span class="error" id="type-error"><?= e($errors['student_type'] ?? '') ?></span>
        <details class="password-change" <?= isset($errors['current_password']) || isset($errors['password']) ? 'open' : '' ?>>
            <summary>Parolayı değiştir</summary>
            <p>Parola değişince diğer oturumlar kapanır ve varsa kurtarma kodun geçersiz olur.</p>
            <div class="password-change-fields">
                <label for="current_password">Mevcut parola</label>
                <input id="current_password" type="password" name="current_password" autocomplete="current-password"
                    aria-describedby="current-error">
                <span class="error" id="current-error"><?= e($errors['current_password'] ?? '') ?></span>
                <label for="password">Yeni parola</label>
                <input id="password" type="password" name="password" minlength="8" autocomplete="new-password"
                    aria-describedby="password-error">
                <span class="error" id="password-error"><?= e($errors['password'] ?? '') ?></span>
            </div>
        </details>
        <button type="submit">Kaydet</button>
    </form>
</section>

<aside>
    <h2>Kurum bağlantım</h2>
    <p>Danışmanının davet koduyla sınıfa katıl veya paylaşımı sonlandır.</p>
    <a href="<?= e(url('/profil/kurum')) ?>">Kurum bağlantımı yönet</a>
    <h2>Hesap ve verilerim</h2>
    <p>Parolanı unutursan kullanmak için bir kurtarma kodu oluştur. Verilerini indirebilir veya hesabını silebilirsin.</p>
    <a href="<?= e(url('/profil/hesap')) ?>">Hesap ayarlarını aç</a>
    <h2>Hedeflerim</h2>
    <p>Üniversite, bölüm, sıralama ve ders hedeflerini güncelle.</p>
    <a href="<?= e(url('/hedefler')) ?>">Hedeflerimi düzenle</a>
    <h2>Çalışma düzenin</h2>
    <p>Hedef derslerini, çalıştığın günleri ve günlük ayırabileceğin süreyi düzenle.</p>
    <a href="<?= e(url('/tercihler')) ?>">Çalışma tercihleri</a>
    <form method="post" action="<?= e(url('/cikis')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
        <button class="secondary">Çıkış yap</button>
    </form>
</aside>
</div>
