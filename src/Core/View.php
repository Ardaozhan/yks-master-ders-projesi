<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    /** Render a template within the application layout. */
    public static function render(string $view, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        extract($data, EXTR_SKIP);
        $title = $title ?? match ($view) {
            'plan/today' => 'Bugün', 'plan/form' => !empty($data['plan']) ? 'Plan düzenle' : 'Plan ekle',
            'summary/index' => 'Haftalık Özet', 'progress/index' => 'Konu İlerlemesi',
            'history/index' => 'Geçmiş', 'history/detail' => 'Geçmiş detayı', 'catalog/index' => 'Katalog',
            'profile/index' => 'Profil', 'auth/login' => 'Giriş', 'auth/register' => 'Kayıt',
            'admin/index' => 'Yönetim', 'errors/404' => 'Sayfa bulunamadı',
            'errors/403' => 'Erişim engellendi', 'errors/405' => 'Yönteme izin verilmiyor', default => '',
        };
        ob_start();
        require dirname(__DIR__, 2) . '/views/' . $view . '.php';
        $content = ob_get_clean();
        require dirname(__DIR__, 2) . '/views/layout.php';
    }
}
