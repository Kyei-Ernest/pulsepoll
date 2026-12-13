<?php
declare(strict_types=1);

/**
 * Router for PHP's built-in server.
 *
 * Run from the pulsepoll directory:
 *   php -S 127.0.0.1:8000 router.php
 */
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if (preg_match('#^/(app|data)(/|$)#', $uri)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

// Keep notes, database files, and logs out of the web root during local use.
if (preg_match('#\.(md|sqlite|sqlite3|db|log)$#i', $uri)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden');
}

if ($uri === '/' || $uri === '') {
    require __DIR__ . '/index.php';
    return true;
}

$candidate = __DIR__ . $uri;
if (is_file($candidate)) {
    return false;
}

http_response_code(404);
require __DIR__ . '/404.php';
return true;
