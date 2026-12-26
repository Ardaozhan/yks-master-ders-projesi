<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth,Session,Validator,View};
use App\Repositories\{AccountRepository,LoginAttemptRepository,UserRepository};
use DomainException;

final class AccountController
{
    public function manage(): void
    {
        $user = (new UserRepository())->find((int)Auth::user()['id']);
        $error = '';
        $code = null;
        $action = input('action');
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            $attempts = new LoginAttemptRepository();
            $key = 'profile:'.Auth::user()['id'];
            $ip = $_SERVER['REMOTE_ADDR'];
            try {
                if (!$user || (int)$user['auth_version']!==Auth::user()['auth_version']) {
                    Auth::logout();
                    redirect('/giris');
                }
                if ($attempts->recentFailuresForEmail($key,900)>=5) {
                    throw new DomainException('Çok fazla deneme. 15 dakika sonra tekrar dene.');
                }
                if (!Auth::verify(rawInput('current_password'),$user['password_hash'])) {
                    $attempts->recordFailure($key,$ip);
                    throw new DomainException('Mevcut parola hatalı.');
                }
                $attempts->clear($key,$ip);
                $repo = new AccountRepository();
                switch ($action) {
                    case 'issue':
                        $code = $repo->issue($user);
                        break;
                    case 'export':
                        $repo->download($user);
                        return;
                    case 'delete':
                        if (input('confirm')!=='HESABIMI SİL') throw new DomainException('Silmek için onay metnini aynen yaz.');
                        $repo->delete($user);
                        Auth::logout();
                        Session::flash('message','Öğrenci hesabın ve bağlı kayıtların silindi.');
                        redirect('/giris');
                    default:
                        throw new DomainException('İşlem seçimi geçersiz.');
                }
            } catch (DomainException $e) {
                $error = $e->getMessage();
            }
        }
        $expires = $user['recovery_expires'] ?? null;
        View::render('profile/account',compact('code','expires','error','action')+['title'=>'Hesap ve verilerim'],$error ? 422 : 200);
    }

    public function recover(): void
    {
        header('Cache-Control: no-store');
        $error = '';
        $email = input('email');
        $status = 200;
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            $status = 422;
            $attempts = new LoginAttemptRepository();
            $ip = $_SERVER['REMOTE_ADDR'];
            $key = 'recover:'.hash('sha256',strtolower($email));
            $password = rawInput('password');
            $errors = (new Validator())->password($password);
            if ($attempts->recentFailuresForEmail($key,900)>=5 || $attempts->recentFailuresForIp($ip,900)>=30) {
                $error = 'Çok fazla deneme. 15 dakika sonra tekrar dene.';
                $status = 429;
            } elseif ($errors) {
                $error = $errors['password'];
            } elseif ($password!==rawInput('repeat_password')) {
                $error = 'Yeni parolalar eşleşmiyor.';
            } else {
                $attempts->recordFailure($key,$ip);
                if (strlen($email)<=254 && filter_var($email,FILTER_VALIDATE_EMAIL)
                    && (new AccountRepository())->recover($email,input('code'),$password)) {
                    $attempts->clear($key,$ip);
                    Auth::logout();
                    Session::flash('message','Parolan yenilendi. Giriş yaptıktan sonra yeni bir kurtarma kodu oluştur.');
                    redirect('/giris');
                }
                $error = 'E-posta veya kurtarma kodu geçersiz ya da kodun süresi doldu.';
            }
        }
        View::render('auth/recover',compact('email','error')+['title'=>'Parolamı yenile'],$status);
    }
}
