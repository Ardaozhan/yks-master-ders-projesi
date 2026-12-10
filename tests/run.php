<?php

declare(strict_types=1);

date_default_timezone_set('Europe/Istanbul');

spl_autoload_register(function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        require dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    }
});
$passed = 0;
$failed = 0;

function check(bool $condition, string $name): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "PASS: $name\n";
    } else {
        $failed++;
        echo "FAIL: $name\n";
    }
}

foreach (glob(__DIR__ . '/*Test.php') as $file) {
    require $file;
}
echo "PASS: $passed, FAIL: $failed\n";
exit($failed > 0 ? 1 : 0);
