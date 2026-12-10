<?php

declare(strict_types=1);

$throttleEmail = 'throttle-test@yks.test';
$throttleIp = '127.0.0.1';
$throttleDb = App\Core\Database::connection();
$throttleUserId = 0;
$throttleCookies = [];
$repo = null;
try {
    $repo = new App\Repositories\LoginAttemptRepository();
    $throttleDb->prepare('DELETE FROM login_attempts WHERE email=?')->execute([$throttleEmail]);
    $repo->recordFailure($throttleEmail, $throttleIp);
    $repo->recordFailure($throttleEmail, '192.0.2.1');
    check($repo->recentFailures($throttleEmail, $throttleIp, 900) === 1, 'throttle pair count');
    check($repo->recentFailuresForEmail($throttleEmail, 900) === 2, 'throttle email count');
    $repo->clear($throttleEmail, $throttleIp);
    check($repo->recentFailures($throttleEmail, $throttleIp, 900) === 0
        && $repo->recentFailuresForEmail($throttleEmail, 900) === 1, 'throttle pair clear');
    $throttleDb->prepare('DELETE FROM login_attempts WHERE email=?')->execute([$throttleEmail]);
    $throttleRequest = static function (string $cookie, string $password) use ($throttleEmail): array {
        global $apiCookie;
        $apiCookie = $cookie;
        [, , $html] = apiRequest('/giris');
        preg_match('/name="_csrf" value="([^"]+)"/', $html, $match);
        return apiRequest('/giris', 'POST', http_build_query(['_csrf' => $match[1] ?? '',
            'email' => '  THROTTLE-TEST@YKS.TEST  ', 'password' => $password]));
    };
    $cookie1 = tempnam(__DIR__, 'cookie-');
    $cookie2 = tempnam(__DIR__, 'cookie-');
    $throttleCookies = [$cookie1, $cookie2];
    $throttleRequest($cookie1, 'wrong');
    check($repo->recentFailuresForEmail($throttleEmail, 900) === 1, 'unknown email failure recorded');
    $throttleDb->prepare('DELETE FROM login_attempts WHERE email=?')->execute([$throttleEmail]);
    $throttleDb->prepare("INSERT INTO users (full_name,email,password_hash,role,student_type) VALUES (?,?,?,'student','grade12')")
        ->execute(['Throttle Test', $throttleEmail, password_hash('Password123', PASSWORD_DEFAULT)]);
    $throttleUserId = (int) $throttleDb->lastInsertId();
    for ($i = 0; $i < 5; $i++) {
        $throttleRequest($cookie1, 'wrong');
    }
    $ipQuery = $throttleDb->prepare('SELECT ip_address FROM login_attempts WHERE email=? LIMIT 1');
    $ipQuery->execute([$throttleEmail]);
    $throttleIp = (string) $ipQuery->fetchColumn();
    check($repo->recentFailures($throttleEmail, $throttleIp, 900) === 5, 'five HTTP failures recorded');
    $throttleRequest($cookie2, 'Password123');
    $apiCookie = $cookie2;
    [, , $html] = apiRequest('/giris');
    check(str_contains($html, 'Çok fazla deneme. Lütfen 15 dakika sonra tekrar deneyin.'),
        'fresh session blocks correct password after five failures');
    $repo->clear($throttleEmail, $throttleIp);
    for ($i = 0; $i < 5; $i++) {
        $repo->recordFailure($throttleEmail, '192.0.2.1');
    }
    $throttleRequest($cookie2, 'wrong');
    [, , $html] = apiRequest('/giris');
    check(str_contains($html, 'E-posta veya parola hatalı')
        && $repo->recentFailures($throttleEmail, $throttleIp, 900) === 1, 'different IP allowed below email limit');
    $repo->clear($throttleEmail, $throttleIp);
    for ($i = 0; $i < 15; $i++) {
        $repo->recordFailure($throttleEmail, '192.0.2.1');
    }
    $repo->clear($throttleEmail, $throttleIp);
    for ($i = 0; $i < 5; $i++) {
        $repo->recordFailure($throttleEmail, '192.0.2.2');
    }
    $throttleRequest($cookie2, 'Password123');
    [, , $html] = apiRequest('/giris');
    check(str_contains($html, 'Çok fazla deneme. Lütfen 15 dakika sonra tekrar deneyin.'), 'email-wide limit blocks another IP');
    $throttleDb->prepare('DELETE FROM login_attempts WHERE email=?')->execute([$throttleEmail]);
    $repo->recordFailure($throttleEmail, $throttleIp);
    [$status, $headers] = $throttleRequest($cookie2, 'Password123');
    check($status === 302 && stripos($headers, 'Location: /bugun') !== false
        && $repo->recentFailures($throttleEmail, $throttleIp, 900) === 0, 'successful login clears pair');
} catch (Throwable $error) {
    check(false, 'login throttle: ' . $error->getMessage());
} finally {
    if ($throttleUserId) {
        $throttleDb->prepare('DELETE FROM users WHERE id=?')->execute([$throttleUserId]);
    }
    if ($repo !== null) {
        $throttleDb->prepare('DELETE FROM login_attempts WHERE email=?')->execute([$throttleEmail]);
    }
    foreach ($throttleCookies as $cookie) {
        unlink($cookie);
    }
}
