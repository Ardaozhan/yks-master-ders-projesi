<?php

declare(strict_types=1);

$hash = App\Core\Auth::hash('example password');
check(App\Core\Auth::verify('example password', $hash), 'password verification');
check(!App\Core\Auth::verify('wrong', $hash), 'wrong password');
$_SESSION['user'] = ['id' => 1, 'role' => 'student'];
check(App\Core\Auth::hasRole('student'), 'matching role');
check(!App\Core\Auth::hasRole('admin'), 'role mismatch');
