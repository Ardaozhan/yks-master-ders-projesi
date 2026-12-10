<?php
declare(strict_types=1);

if (!function_exists('curl_init') || !is_file(dirname(__DIR__) . '/config/config.php')) return;
$accessCookie = tempnam(__DIR__, 'cookie-');
function accessRequest(string $path, ?array $data = null): array
{
    global $accessCookie;
    $c = curl_init('http://localhost:8000' . $path);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5,
        CURLOPT_COOKIEFILE => $accessCookie, CURLOPT_COOKIEJAR => $accessCookie]);
    if ($data !== null) curl_setopt($c, CURLOPT_POSTFIELDS, http_build_query($data));
    $body = curl_exec($c);
    $status = curl_getinfo($c, CURLINFO_RESPONSE_CODE);
    curl_close($c);
    return [$status, (string) $body];
}
if (!accessRequest('/')[0]) { unlink($accessCookie); echo "SKIP: accessibility HTTP server unavailable.\n"; return; }
$db = App\Core\Database::connection();
$id = 0;
try {
    $email = 'access-' . bin2hex(random_bytes(8)) . '@test.local';
    $db->prepare("INSERT INTO users (full_name,email,password_hash,role,student_type) VALUES (?,?,?,'student','grade12')")
        ->execute(['Access Test', $email, password_hash('Password123', PASSWORD_DEFAULT)]);
    $id = (int) $db->lastInsertId();
    [, $html] = accessRequest('/giris');
    check(str_contains($html, '<title>Giriş · YKS MASTER</title>'), 'access login title');
    preg_match('/name="_csrf" value="([^"]+)"/', $html, $m);
    accessRequest('/giris', ['_csrf' => $m[1] ?? '', 'email' => $email, 'password' => 'Password123']);
    $topic = $db->query('SELECT t.id,t.name,s.id AS subject_id,s.name AS subject_name,s.exam_type FROM topics t JOIN subjects s ON s.id=t.subject_id WHERE t.is_active=1 AND s.is_active=1 LIMIT 1')->fetch();
    (new App\Repositories\PlanRepository())->create($id, ['topic_id' => $topic['id'], 'date' => date('Y-m-d'), 'target_minutes' => 30, 'note' => '']);
    [, $html] = accessRequest('/bugun');
    check(str_contains($html, '<title>Bugün · YKS MASTER</title>'), 'access today title');
    check(str_contains($html, 'class="skip-link" href="#main"') && str_contains($html, 'id="main"'), 'access skip link');
    check(str_contains($html, 'data-confirm=') && !preg_match('/\b(?:onsubmit|onclick)=/i', $html), 'access no inline handlers');
    preg_match('/name="csrf-token" content="([^"]+)"/', $html, $m);
    accessRequest('/plan', ['_csrf' => $m[1] ?? '', 'date' => date('Y-m-d'),
        'type' => 'TYT', 'subject_id' => '', 'topic_id' => '', 'target_minutes' => '', 'note' => '']);
    [, $html] = accessRequest('/plan/yeni');
    check((bool) preg_match('/name="topic_id"[^>]*aria-describedby="[^"]+"[^>]*aria-invalid="true"/s', $html), 'access plan error association');
    [, $html] = accessRequest('/gecmis?ders=' . $topic['subject_id'] . '&konu=' . $topic['id']);
    check(str_contains($html, 'data-topic-select="topic"') && str_contains($html, 'Ders: ' . $topic['subject_name']) && str_contains($html, 'Konu: ' . $topic['name']) && !str_contains($html, 'ders=' . $topic['subject_id'] . ', konu='), 'access history readable filters');
    [, $html] = accessRequest('/gecmis?ders=-1');
    check(!str_contains($html, 'Aktif filtreler:'), 'access invalid subject ignored');
    [, $html] = accessRequest('/haftalik');
    check(str_contains($html, '<title>Haftalık Özet · YKS MASTER</title>'), 'access weekly title');
} finally {
    if ($id) {
        $db->prepare('DELETE FROM study_plans WHERE user_id=?')->execute([$id]);
        $db->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
    }
    unlink($accessCookie);
}
