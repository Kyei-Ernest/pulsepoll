<?php
declare(strict_types=1);

define('BASE_DIR', dirname(__DIR__));
define('APP_DIR', __DIR__);
define('DATA_DIR', BASE_DIR . '/data');
define('DB_FILE', DATA_DIR . '/pulsepoll.sqlite');

require_once APP_DIR . '/config.php';
require_once APP_DIR . '/db.php';
require_once APP_DIR . '/helpers.php';

if (!is_dir(DATA_DIR)) {
    @mkdir(DATA_DIR, 0775, true);
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    // Deliberately not HttpOnly: stored XSS can read the session cookie.
    session_name('pulsepoll_lab');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => false,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Bootstrap a normal page: apply the optional access guard, connect to the DB,
 * and create/seed the schema on first run.
 */
function app_boot(): void
{
    lab_guard();
    init_db(db());
}

function lab_guard(): void
{
    if (!LAB_ENABLED) {
        http_response_code(403);
        exit('This site is temporarily unavailable.');
    }

    if (ALLOWED_IPS !== []) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        if (!in_array($ip, ALLOWED_IPS, true)) {
            http_response_code(403);
            exit('Access is restricted.');
        }
    }

    if (LAB_GATE_PASSWORD_HASH !== '' && empty($_SESSION['lab_gate'])) {
        $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
        if ($script !== 'gate.php') {
            $_SESSION['gate_return'] = $_SERVER['REQUEST_URI'] ?? 'index.php';
            header('Location: gate.php');
            exit;
        }
    }
}
