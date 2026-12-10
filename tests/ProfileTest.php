<?php

declare(strict_types=1);

if (!function_exists('apiRequest') || !is_file(dirname(__DIR__) . '/config/config.php')) {
    echo "SKIP: Profile tests need cURL and database configuration.\n";
    return;
}
$apiCookie = tempnam(__DIR__, 'cookie-');
if (!apiRequest('/')[0]) {
    unlink($apiCookie);
    echo "SKIP: Profile server at localhost:8000 is not reachable.\n";
    return;
}
$db = App\Core\Database::connection();
$id = 0;
try {
    $email = 'profile-' . bin2hex(random_bytes(8)) . '@test.local';
    $db->prepare("INSERT INTO users (full_name,email,password_hash,role,student_type) VALUES (?,?,?,'student','grade12')")
        ->execute(['Profile Test', $email, password_hash('Password123', PASSWORD_DEFAULT)]);
    $id = (int) $db->lastInsertId();
    [, , $html] = apiRequest('/giris');
    preg_match('/name="_csrf" value="([^"]+)"/', $html, $match);
    apiRequest('/giris', 'POST', http_build_query(['_csrf' => $match[1] ?? '', 'email' => $email,
        'password' => 'Password123']));
    [, , $html] = apiRequest('/profil');
    check((bool) preg_match('/<details class="password-change"\s*>/', $html), 'profile password section closed by default');
    preg_match('/name="_csrf" value="([^"]+)"/', $html, $match);
    $data = ['_csrf' => $match[1] ?? '', 'full_name' => 'Updated Name', 'student_type' => 'grade12',
        'current_password' => 'autofilled', 'password' => ''];
    apiRequest('/profil', 'POST', http_build_query($data));
    [, , $html] = apiRequest('/profil');
    $find = $db->prepare('SELECT full_name, password_hash FROM users WHERE id=?');
    $find->execute([$id]);
    $user = $find->fetch();
    check($user['full_name'] === 'Updated Name' && password_verify('Password123', $user['password_hash'])
        && str_contains($html, 'Profil güncellendi.'), 'profile ignores autofilled current password');

    $data['current_password'] = 'wrong';
    $data['password'] = 'NewPassword123';
    apiRequest('/profil', 'POST', http_build_query($data));
    [, , $html] = apiRequest('/profil');
    $find->execute([$id]);
    $user = $find->fetch();
    check(str_contains($html, 'Mevcut parola hatalı.') && password_verify('Password123', $user['password_hash']),
        'profile rejects wrong current password');
    check((bool) preg_match('/<details class="password-change"\s+open\s*>/', $html),
        'profile password section opens on error');

    $data['current_password'] = 'Password123';
    apiRequest('/profil', 'POST', http_build_query($data));
    [, , $html] = apiRequest('/profil');
    $find->execute([$id]);
    $user = $find->fetch();
    check(password_verify('NewPassword123', $user['password_hash']) && str_contains($html, 'Profil güncellendi.'),
        'profile changes password with correct current password');
} finally {
    if ($id) {
        $db->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
    }
    unlink($apiCookie);
}
