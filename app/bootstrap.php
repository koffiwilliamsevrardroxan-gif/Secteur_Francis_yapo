<?php
declare(strict_types=1);

define('APP_DIR', __DIR__);
define('ROOT_DIR', dirname(__DIR__));

if (!is_file(APP_DIR . '/config.php')) {
    http_response_code(503);
    exit('Le site n’est pas encore configuré : copiez app/config.sample.php en app/config.php puis ouvrez install.php.');
}
$CONFIG = require APP_DIR . '/config.php';

date_default_timezone_set($CONFIG['timezone'] ?? 'Africa/Abidjan');
error_reporting(E_ALL);
ini_set('display_errors', !empty($CONFIG['debug']) ? '1' : '0');
mb_internal_encoding('UTF-8');

$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
define('IS_HTTPS', $secure);
session_name('sfy_sess');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'secure' => $secure,
    'samesite' => 'Lax',
]);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Frame-Options: SAMEORIGIN');

require APP_DIR . '/db.php';
require APP_DIR . '/helpers.php';
require APP_DIR . '/auth.php';
require APP_DIR . '/calc.php';
require APP_DIR . '/activites.php';
require APP_DIR . '/suivi.php';
require APP_DIR . '/accueil.php';
require APP_DIR . '/layout.php';

if (!defined('SKIP_MAINTENANCE')) {
    migrer_base();
    maintenance_automatique();
}
