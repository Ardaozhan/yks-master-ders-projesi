<?php

declare(strict_types=1);

$script = <<<'PHP'
require $argv[1] . '/src/Core/Auth.php';
session_start();
$_SESSION = ['user' => ['id' => 1], '_csrf' => 'old', 'other' => 'private'];
$oldId = session_id();
App\Core\Auth::logout();
echo json_encode(['data' => $_SESSION, 'rotated' => session_id() !== $oldId]);
PHP;
$process = proc_open([PHP_BINARY, '-r', $script, dirname(__DIR__)], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
if (is_resource($process)) {
    $output = stream_get_contents($pipes[1]);
    $error = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);
    $result = json_decode($output, true);
    if ($exitCode !== 0 || $error !== '') {
        echo "Session test: $error\n";
    }
    check($exitCode === 0 && $error === '' && ($result['data'] ?? null) === [] && ($result['rotated'] ?? false),
        'logout clears session and rotates id');
} else {
    check(false, 'logout clears session and rotates id');
}
