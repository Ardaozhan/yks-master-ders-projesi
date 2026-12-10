<?php

declare(strict_types=1);

if (!function_exists('apiRequest') || !function_exists('curl_init') || !is_file(dirname(__DIR__) . '/config/config.php')) {
    echo "SKIP: input validation integration tests need cURL and database configuration.\n";
    return;
}
$apiCookie = tempnam(__DIR__, 'cookie-');
if (!apiRequest('/')[0]) {
    unlink($apiCookie);
    echo "SKIP: input validation server unavailable.\n";
    return;
}
$db = App\Core\Database::connection();
$userId = 0;
try {
    $email = 'validation-' . bin2hex(random_bytes(8)) . '@test.local';
    $db->prepare("INSERT INTO users (full_name,email,password_hash,role,student_type) VALUES (?,?,?,'student','grade12')")
        ->execute(['Validation Test', $email, password_hash('Password123', PASSWORD_DEFAULT)]);
    $userId = (int) $db->lastInsertId();
    $topic = $db->query('SELECT t.id, s.id AS subject_id, s.exam_type FROM topics t JOIN subjects s ON s.id=t.subject_id WHERE t.is_active=1 AND s.is_active=1 LIMIT 1')->fetch();
    if (!$topic) {
        check(false, 'validation active topic available');
        return;
    }
    [$logoutStatus, $logoutHeaders] = apiRequest('/cikis', 'POST');
    check($logoutStatus === 302 && str_contains($logoutHeaders, '/giris'), 'logout without session redirects');
    [, , $html] = apiRequest('/giris');
    preg_match('/name="_csrf" value="([^"]+)"/', $html, $match);
    apiRequest('/giris', 'POST', http_build_query(['_csrf' => $match[1] ?? '', 'email' => $email, 'password' => 'Password123']));
    [, , $html] = apiRequest('/bugun');
    preg_match('/name="csrf-token" content="([^"]+)"/', $html, $match);
    $token = $match[1] ?? '';
    $data = ['date' => date('Y-m-d'), 'type' => $topic['exam_type'], 'subject_id' => $topic['subject_id'], 'topic_id' => (string) $topic['id'] . 'abc', 'target_minutes' => '45', 'note' => ''];
    apiRequest('/plan', 'POST', http_build_query($data + ['_csrf' => $token]));
    [, , $html] = apiRequest('/plan/yeni');
    check(str_contains($html, 'Geçerli bir ders ve konu seçin.'), 'HTML invalid topic id rejected');
    $headers = ['Content-Type: application/json', 'X-CSRF-Token: ' . $token];
    [$status, , $body] = apiRequest('/api/plans', 'POST', json_encode($data), $headers);
    check($status === 422 && isset(json_decode($body, true)['errors']['topic_id']), 'API invalid topic id rejected');
    $data['topic_id'] = (string) $topic['id'];
    [$status, , $body] = apiRequest('/api/plans', 'POST', json_encode($data), $headers);
    $planId = json_decode($body, true)['data']['id'] ?? 0;
    check($status === 201 && $planId > 0, 'API numeric strings accepted');
    [$status, , $body] = apiRequest('/api/plans/' . $planId . '/status', 'PATCH', '{"status":"completed","actual_minutes":true}', $headers);
    check($status === 422 && isset(json_decode($body, true)['errors']['actual_minutes']), 'API boolean minutes rejected');
    check(apiRequest('/api/plans/' . $planId . '/status', 'PATCH', '{"status":"completed","actual_minutes":"45"}', $headers)[0] === 200, 'API numeric string minutes accepted');
    [, , $html] = apiRequest('/plan/yeni?tarih=2026-02-30');
    check(str_contains($html, 'value="' . date('Y-m-d') . '"') && !str_contains($html, '2026-02-30'), 'invalid form date falls back today');
} finally {
    if ($userId) {
        $db->prepare('DELETE r FROM study_records r JOIN study_plans p ON p.id=r.plan_id WHERE p.user_id=?')->execute([$userId]);
        $db->prepare('DELETE FROM study_plans WHERE user_id=?')->execute([$userId]);
        $db->prepare('DELETE FROM users WHERE id=?')->execute([$userId]);
    }
    unlink($apiCookie);
}
