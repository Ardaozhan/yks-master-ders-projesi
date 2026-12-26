<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Session, Validator, View};
use App\Repositories\UserRepository;
use App\Repositories\LoginAttemptRepository;
use PDOException;

final class AuthController
{
    private const LOGIN_WINDOW_SECONDS = 15 * 60;
    private const LOGIN_PAIR_LIMIT = 5;
    private const LOGIN_EMAIL_LIMIT = 20;
    private const LOGIN_IP_LIMIT = 30;
    private const DUMMY_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
    /** Display and process registration. */
    public function register(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $this->form('register');
            return;
        }
        $attempts = new LoginAttemptRepository();
        $ip = $_SERVER['REMOTE_ADDR'];
        if ($attempts->recentRegistrationsForIp($ip, self::LOGIN_WINDOW_SECONDS) >= 10) {
            $this->fail('register', ['email' => 'Çok fazla deneme. Lütfen 15 dakika sonra tekrar deneyin.'], []);
        }
        $attempts->recordFailure('register:' . hash('sha256', input('email')), $ip);
        $data = [
            'full_name' => input('full_name'),
            'email' => input('email'),
            'student_type' => input('student_type'),
            'password' => rawInput('password'),
        ];
        $errors = (new Validator())->register($data);
        if (!$errors && (new UserRepository())->findByEmail($data['email'])) {
            $errors['email'] = 'Bu e-posta kullanılıyor.';
        }
        if ($errors) {
            $this->fail('register', $errors, $data);
        }
        try {
            (new UserRepository())->create($data + ['password_hash' => Auth::hash($data['password'])]);
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            $this->fail('register', ['email' => 'Bu e-posta kullanılıyor.'], $data);
        }
        Session::flash('message', 'Kaydınız oluşturuldu. Giriş yapabilirsiniz. Profilinden tek kullanımlık kurtarma kodunu almayı unutma.');
        redirect('/giris');
    }

    public function institution(): void
    {
        $this->login('institution');
    }

    /** Both entry points share password checks and throttling. */
    public function login(string $form = 'login'): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $this->form($form);
            return;
        }
        $data = ['email' => input('email')];
        $email = strtolower(trim($data['email']));
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->fail($form, ['general' => 'E-posta veya parola hatalı'], $data);
        }
        $ip = $_SERVER['REMOTE_ADDR'];
        $attempts = new LoginAttemptRepository();
        if ($attempts->recentFailures($email, $ip, self::LOGIN_WINDOW_SECONDS) >= self::LOGIN_PAIR_LIMIT
            || $attempts->recentFailuresForEmail($email, self::LOGIN_WINDOW_SECONDS) >= self::LOGIN_EMAIL_LIMIT
            || $attempts->recentFailuresForIp($ip, self::LOGIN_WINDOW_SECONDS) >= self::LOGIN_IP_LIMIT) {
            $this->fail($form, ['general' => 'Çok fazla deneme. Lütfen 15 dakika sonra tekrar deneyin.'], $data);
        }
        $user = (new UserRepository())->findByEmail($data['email']);
        $valid = Auth::verify(rawInput('password'), $user['password_hash'] ?? self::DUMMY_HASH);
        if (!$user || !$valid || (($form === 'institution') !== ($user['role'] === 'advisor'))
            || ($user['role'] === 'advisor' && !Auth::activeAdvisor((int)$user['id']))) {
            $attempts->recordFailure($email, $ip);
            $this->fail($form, ['general' => 'E-posta veya parola hatalı'], $data);
        }
        $attempts->clear($email, $ip);
        Auth::login($user);
        redirect(Auth::home());
    }

    /** End the current user's session. */
    public function logout(): void
    {
        $advisor = Auth::hasRole('advisor');
        Auth::logout();
        if ($advisor) {
            Session::flash('message', 'Kurum hesabından çıkış yaptınız.');
            redirect('/kurum');
        }
        Session::flash('signed_out', true);
        redirect('/giris');
    }

    private function form(string $name): void
    {
        if ($name === 'login' && Session::pull('signed_out', false)) {
            View::render('auth/logout', ['title' => 'Çıkış yapıldı']);
            return;
        }
        View::render('auth/' . $name, ['title'=>$name === 'institution' ? 'Kurum girişi' : null, 'errors' => Session::pull('errors', []), 'old' => Session::pull('old', [])]);
    }

    private function fail(string $form, array $errors, array $old): never
    {
        unset($old['password']);
        Session::flash('errors', $errors);
        Session::flash('old', $old);
        redirect(match ($form) { 'institution'=>'/kurum', 'login'=>'/giris', default=>'/kayit' });
    }
}
