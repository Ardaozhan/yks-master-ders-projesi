<?php

declare(strict_types=1);

date_default_timezone_set('Europe/Istanbul');

use App\Core\Middleware;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;

if (PHP_SAPI === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $file = realpath(__DIR__ . $path);
    if ($file && str_starts_with($file, __DIR__ . DIRECTORY_SEPARATOR) && is_file($file)) {
        if (in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)
            && preg_match('~^/assets/images/(student|campus)(-480|-840)?[.]webp$~D', $path)) {
            header('Content-Type: image/webp');
            header('Content-Length: ' . filesize($file));
            header('Cache-Control: public, max-age=86400');
            if ($_SERVER['REQUEST_METHOD'] === 'GET') readfile($file);
            return true;
        }
        if (in_array($_SERVER['REQUEST_METHOD'],['GET','HEAD'],true)
            && preg_match('~^/assets/(css|js)/[a-z0-9.-]+\.(css|js)$~D',$path,$match)
            && ($_GET['v'] ?? '')===(string)filemtime($file)) {
            header('Content-Type: '.($match[2]==='js' ? 'text/javascript' : 'text/css').'; charset=utf-8');
            header('Cache-Control: public, max-age=86400');
            header('Content-Length: '.filesize($file));
            if ($_SERVER['REQUEST_METHOD']==='GET') readfile($file);
            return true;
        }
        return false;
    }
}

spl_autoload_register(function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        require dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    }
});

require dirname(__DIR__) . '/src/helpers.php';
ini_set('display_errors', '0');
Session::start();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
if (\App\Core\Auth::user()) {
    header('Cache-Control: no-store');
}

try {
    $configFile = dirname(__DIR__) . '/config/config.php';
    $config = require (is_file($configFile) ? $configFile : dirname(__DIR__) . '/config/config.example.php');
    \App\Core\Auth::refresh();
    $router = new Router($config['base_path']);
    require dirname(__DIR__) . '/src/routes.php';
    $route = $router->match($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
    if (!$route) {
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
        $allowed = $router->allowedMethods($_SERVER['REQUEST_URI']);
        if (str_starts_with($path, rtrim($config['base_path'], '/') . '/api/')) {
            http_response_code($allowed ? 405 : 404);
            header('Content-Type: application/json; charset=utf-8');
            if ($allowed) {
                header('Allow: ' . implode(', ', $allowed));
            }
            echo json_encode(['status' => 'error', 'data' => null, 'error' => $allowed
                ? 'Bu istek yöntemi desteklenmiyor.' : 'İstek bulunamadı.', 'errors' => null], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ($allowed) {
            header('Allow: ' . implode(', ', $allowed));
            ob_start();
            View::render('errors/405', [], 405);
            echo str_replace('Bu yönteme izin verilmiyor', 'Bu istek yöntemi desteklenmiyor.', ob_get_clean());
        } else {
            View::render('errors/404', [], 404);
        }
        exit;
    }
    (new Middleware())->handle($route['middleware'], $_SERVER['REQUEST_URI'], $config['base_path']);
    [$class, $method] = $route['handler'];
    (new $class())->$method(...$route['params']);
} catch (Throwable $error) {
    $message = get_class($error) . ': ' . $error->getMessage()
        . ' @ ' . $error->getFile() . ':' . $error->getLine();
    error_log($message . PHP_EOL, 3, dirname(__DIR__) . '/storage/logs/app.log');
    http_response_code(500);
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
    $base = rtrim($config['base_path'] ?? '', '/');
    if (str_starts_with($path, $base . '/api/')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(
            ['status' => 'error', 'data' => null, 'error' => 'Bir hata oluştu. Lütfen daha sonra tekrar deneyin.',
                'errors' => null],
            JSON_UNESCAPED_UNICODE
        );
    } else {
        echo 'Bir hata oluştu. Lütfen daha sonra tekrar deneyin.';
    }
}
