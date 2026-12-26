<?php

declare(strict_types=1);

if (!function_exists('curl_init') || !is_file(dirname(__DIR__) . '/config/config.php')) {
    echo "SKIP: API tests need cURL and database configuration.\n";
    return;
}

function apiRequest(string $path, string $method = 'GET', string|array|null $body = null, array $headers = []): array
{
    global $apiCookie;
    $curl = curl_init('http://localhost:8000' . $path);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 5,
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $headers, CURLOPT_COOKIEFILE => $apiCookie,
        CURLOPT_COOKIEJAR => $apiCookie]);
    if ($body !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
    }
    $raw = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
    curl_close($curl);
    return [$status, substr((string) $raw, 0, $size), substr((string) $raw, $size)];
}

$apiCookie = tempnam(__DIR__, 'cookie-');
[$reachable] = apiRequest('/');
if (!$reachable) {
    unlink($apiCookie);
    echo "SKIP: API server at localhost:8000 is not reachable.\n";
    return;
}
[$status, $headers, $body] = apiRequest('/giris', 'PUT');
check($status === 405 && stripos($headers, 'Allow: GET, POST') !== false && str_contains($body, '405'),
    'web method allow');
check(apiRequest('/missing-route-for-test', 'PUT')[0] === 404, 'web unknown route');
$db = App\Core\Database::connection();
$email = 'api-' . bin2hex(random_bytes(8)) . '@test.local';
$id = 0;
$otherId = 0;
try {
    $insert = $db->prepare("INSERT INTO users (full_name,email,password_hash,role,student_type) VALUES (?,?,?, 'student', 'grade12')");
    $insert->execute(['API Test', $email, password_hash('Password123', PASSWORD_DEFAULT)]);
    $id = (int) $db->lastInsertId();
    $insert->execute(['API Other', 'other-' . bin2hex(random_bytes(8)) . '@test.local',
        password_hash('Password123', PASSWORD_DEFAULT)]);
    $otherId = (int) $db->lastInsertId();
    $topic = $db->query('SELECT t.id, s.id AS subject_id, s.exam_type FROM topics t JOIN subjects s ON s.id=t.subject_id '
        . 'WHERE t.is_active=1 AND s.is_active=1 LIMIT 1')->fetch();
    check((bool) $topic, 'API active topic available');
    if (!$topic) {
        return;
    }
    check(apiRequest('/api/plans')[0] === 401, 'API unauthenticated');
    [, , $html] = apiRequest('/giris');
    preg_match('/name="_csrf" value="([^"]+)"/', $html, $match);
    $token = $match[1] ?? '';
    apiRequest('/giris', 'POST', http_build_query(['_csrf' => $token, 'email' => $email, 'password' => 'Password123']));
    [, , $html] = apiRequest('/bugun');
    preg_match('/name="csrf-token" content="([^"]+)"/', $html, $match);
    check(!empty($match[1]) && $match[1] !== $token, 'csrf rotates on login');
    $token = $match[1] ?? '';
    $headers = ['Content-Type: application/json', 'X-CSRF-Token: ' . $token];
    $data = ['date' => date('Y-m-d'), 'type' => $topic['exam_type'], 'subject_id' => $topic['subject_id'],
        'topic_id' => $topic['id'], 'target_minutes' => 30, 'note' => ''];
    $otherPlan = (new App\Repositories\PlanRepository())->create($otherId, $data);
    check(apiRequest('/api/plans/' . $otherPlan)[0] === 404, 'API other user plan');
    check(apiRequest('/api/plans?tarih=2026-02-30')[0] === 400, 'API invalid date');
    [$methodStatus, $methodHeaders] = apiRequest('/api/plans/' . $otherPlan, 'POST');
    check($methodStatus === 405 && stripos($methodHeaders, 'Allow: GET, PUT, DELETE') !== false, 'API method allow');
    check(apiRequest('/api/plans', 'POST', '{}', ['Content-Type: application/json'])[0] === 403, 'API csrf required');
    check(apiRequest('/api/plans', 'POST', '{}', ['X-CSRF-Token: ' . $token])[0] === 415, 'API content type');
    check(apiRequest('/api/plans', 'POST', '{', $headers)[0] === 400, 'API invalid JSON');
    [$status, , $body] = apiRequest('/api/plans', 'POST', '{}', $headers);
    check($status === 422 && !empty(json_decode($body, true)['errors']), 'API validation errors');
    [$status, $head, $body] = apiRequest('/api/plans', 'POST', json_encode($data), $headers);
    $planId = json_decode($body, true)['data']['id'] ?? 0;
    check($status === 201 && stripos($head, 'Location: /api/plans/' . $planId) !== false, 'API create and location');
    check(apiRequest('/api/plans?tarih=' . date('Y-m-d'))[0] === 200, 'API list');
    check(apiRequest('/api/plans/' . $planId)[0] === 200, 'API show');
    check(apiRequest('/api/subjects?tur=TYT')[0] === 200, 'API subjects');
    check(apiRequest('/api/konular?ders=' . $topic['subject_id'])[0] === 200, 'API topics');
    check(apiRequest('/api/plans/' . $planId . '/status', 'PATCH', '{"status":"completed"}', $headers)[0] === 422,
        'API completed needs actual');
    check(apiRequest('/api/plans/' . $planId . '/status', 'PATCH',
        '{"status":"completed","actual_minutes":30}', $headers)[0] === 200, 'API status update');
    check(apiRequest('/api/plans/' . $planId, 'PUT', json_encode($data), $headers)[0] === 200, 'API update');
    check(apiRequest('/api/plans/' . $planId, 'DELETE', null, $headers)[0] === 204, 'API delete');
    check(apiRequest('/api/plans/' . $planId)[0] === 404, 'API deleted plan');
    apiRequest('/cikis', 'POST', http_build_query(['_csrf' => $token]));
    [, , $html] = apiRequest('/giris');
    check(str_contains($html, 'Çıkış yaptınız.') && str_contains($html, 'Yeniden giriş yap'), 'dedicated logout screen');
    check(apiRequest('/api/plans')[0] === 401, 'old session cannot read after logout');
    $db->prepare("UPDATE users SET role='admin' WHERE id=?")->execute([$id]);
    [, , $html] = apiRequest('/giris');
    preg_match('/name="_csrf" value="([^"]+)"/', $html, $match);
    check(!empty($match[1]) && $match[1] !== $token, 'csrf rotates on logout');
    apiRequest('/giris', 'POST', http_build_query(['_csrf' => $match[1] ?? '', 'email' => $email,
        'password' => 'Password123']));
    check(apiRequest('/api/plans')[0] === 403, 'API student role required');
    check(apiRequest('/api/v1/session')[0]===403 && apiRequest('/profil/hesap')[0]===403,'account and journal require student role');
    $db->prepare("UPDATE users SET role='student' WHERE id=?")->execute([$id]);
    check(apiRequest('/api/v1/session')[0]===401,'role change independently invalidates existing session');
} finally {
    foreach ([$id, $otherId] as $userId) {
        if (!$userId) {
            continue;
        }
        $db->prepare('DELETE r FROM study_records r JOIN study_plans p ON p.id=r.plan_id WHERE p.user_id=?')
            ->execute([$userId]);
        $db->prepare('DELETE FROM study_plans WHERE user_id=?')->execute([$userId]);
        $db->prepare('DELETE FROM users WHERE id=?')->execute([$userId]);
    }
    unlink($apiCookie);
}
