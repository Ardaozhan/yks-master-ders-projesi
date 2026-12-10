<?php

declare(strict_types=1);

$v = new App\Core\Validator();
check($v->register([
    'full_name' => 'Ada',
    'email' => 'ada@example.org',
    'password' => '12345678',
    'student_type' => 'grade12',
]) === [], 'valid registration');
$errors = $v->register([
    'full_name' => 'A',
    'email' => 'bad',
    'password' => 'short',
    'student_type' => 'invalid',
]);
check(count($errors) === 4, 'registration errors');
$valid = ['full_name' => 'Ada', 'email' => 'ada@example.org', 'student_type' => 'grade12'];
check(isset($v->register($valid + ['password' => '1234567'])['password']), 'password 7 characters fails');
check(!isset($v->register($valid + ['password' => '12345678'])['password']), 'password 8 characters passes');
check(isset($v->register($valid + ['password' => 'şşşşşşş'])['password']), 'password 7 Turkish characters fails');
check(!isset($v->register($valid + ['password' => str_repeat('a', 72)])['password']), 'password 72 bytes passes');
check(isset($v->register($valid + ['password' => str_repeat('a', 73)])['password']), 'password 73 bytes fails');
check(isset($v->register([
    'full_name' => str_repeat('a', 101),
    'email' => 'x@y.com',
    'password' => '12345678',
    'student_type' => 'graduate',
])['full_name']), 'name maximum');
