<?php
declare(strict_types=1);
use App\Core\Csrf;
?>
<section class="journal">
<h1>Çalışma tercihleri</h1>
<p>Öncelikli derslerini ve haftanın hangi günleri zaman ayırabileceğini seç. Bunları daha sonra değiştirebilirsin.</p>
<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
<form method="post" action="<?= e(url('/tercihler')) ?>">
    <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
    <fieldset><legend>Hedef dersler</legend>
        <div class="choice-grid">
        <?php foreach ($choices as $subject): ?>
            <label class="choice"><input type="checkbox" name="subjects[]" value="<?= (int) $subject['id'] ?>"
                <?= in_array((int) $subject['id'], $prefs['subjects'] ?? [], true) ? 'checked' : '' ?>>
                <?= e($subject['exam_type'] . ' ' . $subject['name']) ?></label>
        <?php endforeach; ?>
        </div>
    </fieldset>
    <fieldset><legend>Müsait olduğun günler</legend>
        <div class="choice-grid">
        <?php foreach ([1=>'Pazartesi','Salı','Çarşamba','Perşembe','Cuma','Cumartesi','Pazar'] as $i=>$day): ?>
            <label class="choice"><input type="checkbox" name="days[]" value="<?= $i ?>"
                <?= in_array($i, $prefs['days'] ?? [], true) ? 'checked' : '' ?>> <?= e($day) ?></label>
        <?php endforeach; ?>
        </div>
        <label for="minutes">Seçtiğin günlerde kaç dakika çalışabilirsin?</label>
        <input id="minutes" type="number" name="minutes" min="1" max="1440" value="<?= e($prefs['minutes'] ?? '') ?>">
    </fieldset>
    <button>Kaydet</button>
    <a href="<?= e(url('/bugun')) ?>">Vazgeç</a>
</form>
</section>
