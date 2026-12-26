<?php
declare(strict_types=1);
use App\Core\Csrf;
?>
<section class="journal goals">
    <div class="line page-heading">
        <h1>Hedeflerim</h1><a href="<?= e(url('/haftalik')) ?>">Haftamı gör</a>
    </div>
    <p>Yalnızca takip etmek istediğin alanları doldur. Bir hedefi kaldırmak için alanı boşaltıp kaydet.</p>
    <?php if ($errors): ?><div role="alert" class="error"><?= e(implode(' ', array_unique($errors))) ?></div><?php endif; ?>
    <form method="post" action="<?= e(url('/hedefler')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
        <div class="goals-grid">
            <section>
                <h2>Sınav hedefim</h2>
                <div class="goal-pair">
                    <label>Sınav yılı<input name="exam_year" type="number" min="2000" max="2100" inputmode="numeric" value="<?= e($profile['exam_year'] ?? '') ?>"></label>
                    <label>Alan<select name="track"><option value="">Seçmedim</option>
                        <?php foreach ($tracks as $key=>$label): ?>
                            <option value="<?= e($key) ?>" <?= ($profile['track'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select></label>
                </div>
                <label>Üniversite<input name="university" maxlength="120" autocomplete="off" value="<?= e($profile['university'] ?? '') ?>"></label>
                <label>Bölüm<input name="department" maxlength="120" value="<?= e($profile['department'] ?? '') ?>"></label>
                <label>Hedef sıralama<input name="target_rank" type="number" min="1" max="99999999" inputmode="numeric" placeholder="Örneğin 25000" value="<?= e($profile['target_rank'] ?? '') ?>"></label>
            </section>
            <section>
                <h2>Ders hedeflerim</h2>
                <p>Haftalık soru hedefini pazartesiden pazara takip edebilirsin. Hedef netini sınav için belirle.</p>
                <?php foreach (['TYT','AYT'] as $exam): ?>
                <details <?= $exam === 'TYT' || $errors ? 'open' : '' ?>>
                    <summary><?= $exam ?> dersleri</summary>
                    <div class="target-line" aria-hidden="true"><b>Ders</b><b>Soru / hafta</b><b>Hedef net</b></div>
                    <?php foreach ($subjects as $id=>$label): if (!str_starts_with($label, $exam)) continue; ?>
                    <div class="target-line">
                        <span><?= e(explode(' · ', $label, 2)[1]) ?></span>
                        <input type="number" inputmode="numeric" min="1" max="999999" name="targets[<?= (int) $id ?>][weekly_questions]" aria-label="<?= e($label) ?> haftalık soru hedefi" value="<?= e($targets[$id]['weekly_questions'] ?? '') ?>" <?= isset($errors['q'.$id]) ? 'aria-invalid="true"' : '' ?>>
                        <input type="text" inputmode="decimal" maxlength="6" name="targets[<?= (int) $id ?>][target_net]" aria-label="<?= e($label) ?> hedef neti" value="<?= e(str_replace('.', ',', (string) ($targets[$id]['target_net'] ?? ''))) ?>" <?= isset($errors['n'.$id]) ? 'aria-invalid="true"' : '' ?>>
                    </div>
                    <?php endforeach; ?>
                </details>
                <?php endforeach; ?>
            </section>
        </div>
        <button type="submit">Hedefleri kaydet</button>
        <a href="<?= e(url('/bugun')) ?>">Günlüğe dön</a>
    </form>
</section>
