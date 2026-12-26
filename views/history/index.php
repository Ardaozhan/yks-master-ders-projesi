<?php
declare(strict_types=1);
use App\Core\{Duration,LearningEntry};
$labels = ['planned' => 'Planlandı', 'in_progress' => 'Devam ediyor', 'completed' => 'Tamamlandı'];
$active = $resource ? ['Kaynak: '.$resource['name']] : [];
if (isset($filters['tur'])) $active[]=LearningEntry::LABELS[$filters['tur']];
$results = ['detayli'=>'Dağılımı girilen sorular', 'eksik'=>'Yalnızca adedi girilen sorular'];
if (isset($filters['sonuc'])) $active[] = $results[$filters['sonuc']];
if (isset($filters['serbest'])) $active[]='Ders seçilmemiş';
foreach (['baslangic' => 'Başlangıç', 'bitis' => 'Bitiş'] as $key => $label) {
    if ($filters[$key] !== '') $active[] = $label . ': ' . $filters[$key];
}
foreach ($subjects as $subject) if ((string) $subject['id'] === $filters['ders']) $active[] = 'Ders: ' . $subject['name'];
foreach ($allTopics as $topic) if ((string) $topic['id'] === $filters['konu']) $active[] = 'Konu: ' . $topic['name'];
?>
<div class="line page-heading"><h1>Geçmişim</h1><a href="<?= e(url('/denemeler')) ?>">Deneme geçmişi</a></div>
<div class="history-tools">
    <nav class="segments" aria-label="Tarih aralığı">
        <?php foreach ([7=>'Son 7 gün',30=>'Son 30 gün',0=>'Tüm tarihler'] as $days=>$period):
            $range = $filters;
            $range['baslangic'] = $days ? date('Y-m-d', strtotime('-'.($days-1).' days')) : '';
            $range['bitis'] = $days ? date('Y-m-d') : '';
        ?>
            <a href="<?= e(url('/gecmis?'.http_build_query($range))) ?>" <?= $range === $filters ? 'aria-current="page"' : '' ?>><?= $period ?></a>
        <?php endforeach; ?>
    </nav>
    <a href="<?= e(url('/bugun')) ?>">Günlüğe ekle</a>
</div>
<form method="get" action="<?= e(url('/gecmis')) ?>" role="search" aria-label="Çalışma geçmişi">
    <label for="history-query">Video, öğretmen, konu veya kaynak ara</label>
    <div class="history-search">
        <input id="history-query" type="search" name="q" maxlength="120" value="<?= e($filters['q'] ?? '') ?>"
            <?= isset($errors['q']) ? 'aria-invalid="true" aria-describedby="query-error"' : '' ?>>
        <button type="submit">Ara</button>
    </div>
    <?php if (isset($errors['q'])): ?><p role="alert" class="error" id="query-error"><?= e($errors['q']) ?></p><?php endif; ?>
<details class="filter-box" <?= isset($errors['baslangic']) || isset($errors['bitis']) ? 'open' : '' ?>>
<summary>Tarih, ders ve kayıt türüne göre filtrele</summary>
<div class="toolbar history-filters">
    <div class="field">
    <?php if ($resource): ?><input type="hidden" name="kaynak" value="<?= (int) $resource['id'] ?>"><?php endif; ?>
    <?php if (isset($filters['serbest'])): ?><input type="hidden" name="serbest" value="1"><?php endif; ?>
    <label for="start">Başlangıç</label>
    <input id="start" type="date" name="baslangic" value="<?= e($filters['baslangic']) ?>" aria-describedby="start-error" <?= isset($errors['baslangic']) ? 'aria-invalid="true"' : '' ?>>
    <span class="error" id="start-error"><?= e($errors['baslangic'] ?? '') ?></span>
    </div><div class="field">
    <label for="end">Bitiş</label>
    <input id="end" type="date" name="bitis" value="<?= e($filters['bitis']) ?>" aria-describedby="end-error" <?= isset($errors['bitis']) ? 'aria-invalid="true"' : '' ?>>
    <span class="error" id="end-error"><?= e($errors['bitis'] ?? '') ?></span>
    </div><div class="field">
    <label for="subject">Ders</label>
    <select id="subject" name="ders" data-topic-select="topic" data-history-topics="<?= e(json_encode($allTopics, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) ?>">
        <option value="">Tüm dersler</option>
        <?php foreach ($subjects as $subject): ?>
            <option value="<?= e($subject['id']) ?>"
                <?= $filters['ders'] === (string) $subject['id'] ? 'selected' : '' ?>>
                <?= e($subject['exam_type'] . ' — ' . $subject['name'] . (!$subject['is_active'] ? ' (pasif)' : '')) ?>
            </option>
        <?php endforeach; ?>
    </select>
    </div><div class="field">
    <label for="topic">Konu</label>
    <select id="topic" name="konu">
        <option value="">Tüm konular</option>
        <?php foreach ($topics as $topic): ?>
            <option value="<?= e($topic['id']) ?>" <?= $filters['konu'] === (string) $topic['id'] ? 'selected' : '' ?>>
                <?= e($topic['name'] . (!$topic['is_active'] ? ' (pasif)' : '')) ?>
            </option>
        <?php endforeach; ?>
    </select>
    </div>
    <div class="field">
        <label for="history-kind">Kayıt türü</label>
        <select name="tur" id="history-kind">
            <option value="">Tümü</option>
            <?php foreach (LearningEntry::LABELS as $id=>$label): ?>
                <option value="<?= $id ?>" <?= ($filters['tur'] ?? '')===$id ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label for="history-result">Soru sonuçları</label>
        <select name="sonuc" id="history-result">
            <option value="">Tümü</option>
            <?php foreach ($results as $key=>$label): ?>
                <option value="<?= $key ?>" <?= ($filters['sonuc'] ?? '')===$key ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit">Filtrele</button>
</div>
</details>
</form>
<?php if (isset($filters['q'])) $active[] = 'Arama: '.$filters['q']; ?>
<?php if ($active): ?>
    <p class="history-active">Aktif filtreler: <?= e(implode(', ', $active)) ?>
        · <a href="<?= e(url('/gecmis')) ?>">Filtreleri temizle</a></p>
<?php endif; ?>
<?php if ($records || $sessionPage > 1): ?>
<section><h2>Çalışma kayıtları</h2>
<?php require __DIR__ . '/../plan/records.php'; ?>
<nav aria-label="Çalışma kayıtları">
<?php if ($sessionPage > 1): ?><a href="<?= e(url('/gecmis?' . http_build_query($filters + ['sayfa'=>$page,'oturum'=>$sessionPage-1]))) ?>">Önceki kayıtlar</a><?php endif; ?>
<?php if ($moreRecords): ?><a href="<?= e(url('/gecmis?' . http_build_query($filters + ['sayfa'=>$page,'oturum'=>$sessionPage+1]))) ?>">Sonraki kayıtlar</a><?php endif; ?>
</nav></section>
<?php endif; ?>
<?php if ($plans): ?><h2>Planlar</h2><?php endif; ?>
<?php if (!$errors && !$hasData && !$active): ?>
    <div class="empty-state"><p>Henüz çalışma kaydın yok.</p><a class="button" href="<?= e(url('/bugun')) ?>">Günlüğe ekle</a></div>
<?php elseif (!$errors && !$plans && !$records): ?>
    <div class="empty-state"><p>Bu filtrelerle eşleşen kayıt yok.</p><a class="button" href="<?= e(url('/gecmis')) ?>">Filtreleri temizle</a></div>
<?php endif; ?>
<?php if ($plans): ?><div class="history-list table-wrap"><table>
<thead><tr><th>Tarih</th><th>Sınav · Ders</th><th>Konu</th><th>Durum</th><th>Hedef</th><th>Gerçekleşen</th></tr></thead><tbody>
<?php foreach ($plans as $plan): ?>
    <tr>
        <td class="history-date"><?= e(date('d.m.Y', strtotime($plan['plan_date']))) ?></td>
        <td class="history-subject" title="<?= e($plan['exam_type'] . ' · ' . $plan['subject_name']) ?>"><?= e($plan['exam_type'] . ' · ' . $plan['subject_name']) ?></td>
        <td class="history-topic"><a href="<?= e(url('/gecmis/detay?' . http_build_query($filters + ['id'=>$plan['id'],'sayfa'=>$page,'oturum'=>$sessionPage]))) ?>"><?= e($plan['topic_name']) ?></a></td>
        <td class="history-status"><span class="badge badge-<?= e($plan['status']) ?>"><?= e($labels[$plan['status']]) ?></span></td>
        <td class="history-target"><?= e(Duration::formatMinutes((int) $plan['target_minutes'])) ?></td>
        <td class="history-actual"><?= $plan['actual_minutes'] !== null ? e(Duration::formatMinutes((int) $plan['actual_minutes'])) : '—' ?></td>
    </tr>
<?php endforeach; ?>
</tbody></table></div><?php endif; ?>
<nav class="segments" aria-label="Sayfalama">
    <?php if ($page > 1): ?>
        <a href="<?= e(url('/gecmis?' . http_build_query($filters + ['oturum'=>$sessionPage,'sayfa' => $page - 1]))) ?>">Önceki</a>
    <?php endif; ?>
    <?php if ($page * 20 < $total): ?>
        <a href="<?= e(url('/gecmis?' . http_build_query($filters + ['oturum'=>$sessionPage,'sayfa' => $page + 1]))) ?>">Sonraki</a>
    <?php endif; ?>
</nav>
