<?php
declare(strict_types=1);
?>
<details class="quick-session" id="quick-session">
    <summary>Süre ekle</summary>
    <form method="post" action="<?= e(url('/calisma')) ?>">
        <input type="hidden" name="_csrf" value="<?= e($token) ?>">
        <input type="hidden" name="request_key" value="<?= bin2hex(random_bytes(16)) ?>">
        <input type="hidden" name="plan" value="<?= (int) $focus['id'] ?>">
        <input type="hidden" name="date" value="<?= e($date) ?>">
        <label for="session-minutes">Bu oturumda kaç dakika çalıştın?</label>
        <input type="number" inputmode="numeric" id="session-minutes" data-left="<?= (int) $left ?>" name="actual_minutes" min="1" max="600" required>
        <label class="choice"><input type="checkbox" name="finished" value="1"> Bu planı tamamladım</label>
        <details class="quick-note">
            <summary>Not ekle</summary>
            <label for="quick-note" class="visually-hidden">Çalışma notu</label>
            <textarea id="quick-note" name="note" maxlength="255"></textarea>
        </details>
        <button type="submit">Kaydet</button>
    </form>
</details>
