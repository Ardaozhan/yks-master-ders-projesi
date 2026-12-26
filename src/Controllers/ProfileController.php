<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Session, Validator, View};
use App\Repositories\UserRepository;
use App\Repositories\LoginAttemptRepository;

final class ProfileController
{
    /** Display the current student's profile. */
    public function index(): void
    {
        $user = (new UserRepository())->find((int) Auth::user()['id']);
        $old = Session::pull('profile_old', []);
        $errors = Session::pull('profile_errors', []);
        View::render('profile/index', compact('user', 'old', 'errors'));
    }

    /** Validate and save the current student's profile. */
    public function store(): void
    {
        $repo = new UserRepository();
        $user = $repo->find((int) Auth::user()['id']);
        $data = ['full_name' => input('full_name'), 'student_type' => input('student_type')];
        $password = rawInput('password');
        $current = rawInput('current_password');
        $errors = (new Validator())->profile($data, $password);
        $attempts = new LoginAttemptRepository();
        $key = 'profile:' . $user['id'];
        $ip = $_SERVER['REMOTE_ADDR'];
        if ($password !== '') {
            if ($attempts->recentFailuresForEmail($key, 900) >= 5) {
                $errors['current_password'] = 'Çok fazla deneme. Lütfen 15 dakika sonra tekrar deneyin.';
            } elseif (!Auth::verify($current, $user['password_hash'])) {
                $attempts->recordFailure($key, $ip);
                $errors['current_password'] = 'Mevcut parola hatalı.';
            }
        }
        if ($errors) {
            Session::flash('profile_errors', $errors);
            Session::flash('profile_old', $data);
            redirect('/profil');
        }
        if (!$repo->updateProfile((int)$user['id'],$data,$password!=='' ? Auth::hash($password) : null,Auth::user()['auth_version'])) {
            Auth::logout();
            redirect('/giris');
        }
        if ($password !== '') {
            $attempts->clear($key, $ip);
            $_SESSION['user']['auth_version']++;
            session_regenerate_id(true);
            unset($_SESSION['_csrf']);
        }
        $_SESSION['user']['full_name'] = $data['full_name'];
        Session::flash('message', 'Profil güncellendi.');
        redirect('/profil');
    }
}
