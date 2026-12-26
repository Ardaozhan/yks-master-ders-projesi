<?php
declare(strict_types=1);
use App\Core\Csrf;
?>
<h1>Plan silinsin mi?</h1>
<p><?= e($plan['topic_name']) ?> planı kaldırılacak. Çalıştığın süreler ve çalışma notların geçmişte kalacak.</p>
<form method="post" action="<?= e(url('/plan/sil')) ?>">
    <input type="hidden" name="_csrf" value="<?= e(Csrf::token()) ?>">
    <input type="hidden" name="id" value="<?= (int) $plan['id'] ?>">
    <button name="confirm" value="yes" class="danger">Planı sil</button>
    <a href="<?= e(url('/bugun?tarih=' . $plan['plan_date'])) ?>">Vazgeç</a>
</form>
