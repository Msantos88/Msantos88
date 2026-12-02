<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('APP', __DIR__);

$configFile = ROOT . '/config.php';
$GLOBALS['CONFIG'] = is_file($configFile) ? require $configFile : null;

$cfg = $GLOBALS['CONFIG'] ?? [];
date_default_timezone_set($cfg['timezone'] ?? 'America/Sao_Paulo');
mb_internal_encoding('UTF-8');

if (!empty($cfg['debug'])) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name('czs_sess');
session_set_cookie_params([
    'lifetime' => 60 * 60 * 24 * 30,
    'path' => '/',
    'secure' => $https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

require APP . '/helpers.php';
require APP . '/db.php';
require APP . '/auth.php';
require APP . '/domain.php';
require APP . '/layout.php';
