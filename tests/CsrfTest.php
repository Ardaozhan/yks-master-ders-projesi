<?php

declare(strict_types=1);

$_SESSION = [];
$token = App\Core\Csrf::token();
check(App\Core\Csrf::verify($token), 'valid csrf');
check(!App\Core\Csrf::verify('invalid'), 'invalid csrf');
check(!App\Core\Csrf::verify(null), 'missing csrf');
