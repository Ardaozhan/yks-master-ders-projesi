<?php
declare(strict_types=1);

if (!function_exists('apiRequest') || !is_file(dirname(__DIR__) . '/config/config.php')) {
    echo "SKIP: Security hardening needs HTTP and database configuration.\n";
    return;
}
$apiCookie = tempnam(__DIR__, 'cookie-');
$securityDb = App\Core\Database::connection();
$securityPrefix = 'security-' . bin2hex(random_bytes(6));
$securityUserId = 0;
$securityIp = '127.0.0.1';
$securityRows = [];
try {
    [$status, $headers] = apiRequest('/giris');
    check($status === 200 && stripos($headers, 'X-Frame-Options: DENY') !== false
        && stripos($headers, 'X-Content-Type-Options: nosniff') !== false
        && stripos($headers, 'Referrer-Policy: same-origin') !== false
        && stripos($headers, 'Content-Security-Policy:') !== false, 'security headers');
    [$status, , $body] = apiRequest('/giris', 'PUT');
    check($status === 405 && str_contains($body, 'Bu istek yöntemi desteklenmiyor.'), 'security HTML 405');
    [$status, , $body] = apiRequest('/api/plans', 'PUT');
    check($status === 405 && str_contains($body, 'Bu istek yöntemi desteklenmiyor.'), 'security JSON 405');
    [$status, , $body] = apiRequest('/api/nonexistent');
    check($status === 404 && str_contains($body, 'İstek') && !str_contains($body, '\\u0130'), 'security JSON preserves Turkish characters');
    $send = static function (string $path, array $data): array {
        [, , $html] = apiRequest($path);
        preg_match('/name="_csrf" value="([^"]+)"/', $html, $m);
        return apiRequest($path, 'POST', http_build_query(['_csrf' => $m[1] ?? ''] + $data));
    };
    $unknown = $securityPrefix . '@test.local';
    $securityRows[] = $unknown;
    $send('/giris', ['email' => $unknown, 'password' => 'wrong']);
    [, , $html] = apiRequest('/giris');
    check(str_contains($html, 'E-posta veya parola hatalı'), 'security unknown login');
    $stmt = $securityDb->prepare('SELECT ip_address FROM login_attempts WHERE email=? LIMIT 1');
    $stmt->execute([$unknown]);
    $securityIp = (string) ($stmt->fetchColumn() ?: $securityIp);
    $long = str_repeat('a', 245) . '@test.local';
    $send('/giris', ['email' => $long, 'password' => 'wrong']);
    [, , $html] = apiRequest('/giris');
    $stmt = $securityDb->prepare('SELECT COUNT(*) FROM login_attempts WHERE email=?');
    $stmt->execute([$long]);
    check(str_contains($html, 'E-posta veya parola hatalı') && (int) $stmt->fetchColumn() === 0,
        'security long email rejected without row');
    $repo = new App\Repositories\LoginAttemptRepository();
    for ($i = 0; $i < 30; $i++) {
        $key = $securityPrefix . '-' . $i . '@test.local';
        $securityRows[] = $key;
        $repo->recordFailure($key, $securityIp);
    }
    $send('/giris', ['email' => $unknown, 'password' => 'wrong']);
    [, , $html] = apiRequest('/giris');
    check(str_contains($html, 'Çok fazla deneme.'), 'security IP-wide login throttle');
    $delete = $securityDb->prepare('DELETE FROM login_attempts WHERE email=?');
    foreach ($securityRows as $key) { $delete->execute([$key]); }
    $securityRows[] = 'register:' . hash('sha256', $unknown);
    for ($i = 0; $i < 11; $i++) { $send('/kayit', ['email' => $unknown]); }
    [, , $html] = apiRequest('/kayit');
    check(str_contains($html, 'Çok fazla deneme.'), 'security registration throttle');
    $securityDb->prepare("INSERT INTO users (full_name,email,password_hash,role,student_type) VALUES (?,?,?,'student','grade12')")
        ->execute(['Security Test', $unknown, password_hash('Password123', PASSWORD_DEFAULT)]);
    $securityUserId = (int) $securityDb->lastInsertId();
    $send('/giris', ['email' => $unknown, 'password' => 'Password123']);
    [, $headers, $html] = apiRequest('/profil');
    check(stripos($headers, 'Cache-Control: no-store') !== false, 'security authenticated no-store');
    preg_match('/name="_csrf" value="([^"]+)"/', $html, $m);
    $token = $m[1] ?? '';
    $data = ['_csrf' => $token, 'full_name' => 'Security Test', 'student_type' => 'grade12',
        'current_password' => 'Password123', 'password' => 'NewPassword123'];
    preg_match('/PHPSESSID\s+([^\s]+)/', file_get_contents($apiCookie), $cookieBefore);
    [, $headers] = apiRequest('/profil', 'POST', http_build_query($data));
    preg_match('/PHPSESSID\s+([^\s]+)/', file_get_contents($apiCookie), $cookieAfter);
    [, , $html] = apiRequest('/profil');
    preg_match('/name="_csrf" value="([^"]+)"/', $html, $m);
    check(!empty($cookieBefore[1]) && !empty($cookieAfter[1]) && $cookieBefore[1] !== $cookieAfter[1]
        && ($m[1] ?? '') !== $token,
        'security password rotates session and csrf');
    $data['_csrf'] = $m[1] ?? '';
    $securityRows[] = 'profile:' . $securityUserId;
    $data['current_password'] = 'wrong';
    for ($i = 0; $i < 5; $i++) { apiRequest('/profil', 'POST', http_build_query($data)); }
    $data['current_password'] = 'NewPassword123';
    apiRequest('/profil', 'POST', http_build_query($data));
    [, , $html] = apiRequest('/profil');
    check(str_contains($html, 'Çok fazla deneme.'), 'security current password throttle');
} catch (Throwable $error) {
    check(false, 'security hardening: ' . $error->getMessage());
} finally {
    $delete = $securityDb->prepare('DELETE FROM login_attempts WHERE email=?');
    foreach ($securityRows as $key) { $delete->execute([$key]); }
    if ($securityUserId) { $securityDb->prepare('DELETE FROM users WHERE id=?')->execute([$securityUserId]); }
    unlink($apiCookie);
}
