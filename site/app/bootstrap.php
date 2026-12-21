<?php
declare(strict_types=1);

define('APP_ROOT', __DIR__);
define('PUBLIC_ROOT', dirname(__DIR__));

$composer = PUBLIC_ROOT . '/vendor/autoload.php';
if (is_file($composer)) {
    require $composer;
} else {
    spl_autoload_register(static function (string $class): void {
        $prefix = 'App\\';
        if (!str_starts_with($class, $prefix)) {
            return;
        }
        $rel = str_replace('\\', '/', substr($class, strlen($prefix)));
        $file = APP_ROOT . '/src/' . $rel . '.php';
        if (is_file($file)) {
            require $file;
        }
    });
}

require APP_ROOT . '/src/helpers.php';

$configFile = PUBLIC_ROOT . '/config.php';
if (!is_file($configFile)) {
    $configFile = PUBLIC_ROOT . '/config.example.php';
}
/** @var array $config */
$config = require $configFile;
$GLOBALS['config'] = $config;

date_default_timezone_set($config['app']['timezone'] ?? 'America/Edmonton');

if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
    session_name($config['app']['session_name'] ?? 'spvc_italy_sess');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (empty($config['app']['debug'])) {
    ini_set('display_errors', '0');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
}
