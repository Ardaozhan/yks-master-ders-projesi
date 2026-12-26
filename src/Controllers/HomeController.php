<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, View};

final class HomeController
{
    /** Display the home page or redirect signed-in users. */
    public function index(): void
    {
        if (Auth::user()) {
            redirect(Auth::home());
        }
        $this->intro();
    }

    public function intro(): void
    {
        $admin = Auth::hasRole('admin');
        View::render('home', [
            'accountPath' => Auth::user() ? Auth::home() : null,
            'accountLabel' => $admin ? 'Yönetim' : (Auth::hasRole('advisor') ? 'Kurum paneli' : 'Günlüğüme dön'),
        ]);
    }
}
