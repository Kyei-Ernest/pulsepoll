<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

function require_login(): void
{
    if (!current_user()) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? 'dashboard.php';
        redirect('login.php');
    }
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        exit('Admin access required.');
    }
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function take_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function site_setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (db()->query('SELECT key, value FROM settings')->fetchAll() as $row) {
            $cache[$row['key']] = $row['value'];
        }
    }
    return $cache[$key] ?? $default;
}

function absolute_url(string $path = ''): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $base = ($base === '/' || $base === '.') ? '' : rtrim($base, '/');
    return $scheme . '://' . $host . $base . '/' . ltrim($path, '/');
}

function poll_url(int $id): string
{
    return absolute_url('poll.php?id=' . $id);
}

function time_ago(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $time = strtotime($datetime);
    if ($time === false) {
        return '';
    }
    $diff = time() - $time;
    if ($diff < 60) {
        return 'just now';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . 'm ago';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . 'h ago';
    }
    if ($diff < 604800) {
        return floor($diff / 86400) . 'd ago';
    }
    return date('M j', $time);
}

function format_date(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $time = strtotime($datetime);
    return $time ? date('M j, Y', $time) : '';
}

function poll_total_votes(int $pollId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM votes WHERE poll_id = ?');
    $stmt->execute([$pollId]);
    return (int) $stmt->fetchColumn();
}

function poll_options_with_counts(int $pollId): array
{
    $stmt = db()->prepare(
        'SELECT o.id, o.label, o.position, COUNT(v.id) AS votes
         FROM options o
         LEFT JOIN votes v ON v.option_id = o.id
         WHERE o.poll_id = ?
         GROUP BY o.id
         ORDER BY o.position, o.id'
    );
    $stmt->execute([$pollId]);
    return $stmt->fetchAll();
}

function has_voted(int $pollId): bool
{
    return isset($_COOKIE['voted_' . $pollId]);
}

function mark_voted(int $pollId): void
{
    setcookie('voted_' . $pollId, '1', [
        'expires' => time() + 31536000,
        'path' => '/',
        'httponly' => false,
        'samesite' => 'Lax',
    ]);
}

function is_poll_closed(array $poll): bool
{
    if (($poll['status'] ?? '') === 'closed') {
        return true;
    }
    if (!empty($poll['close_at'])) {
        $close = strtotime((string) $poll['close_at']);
        if ($close !== false && $close < time()) {
            return true;
        }
    }
    return false;
}

function category_class(string $category): string
{
    $map = [
        'Campus' => 'cat-campus',
        'Food' => 'cat-food',
        'Tech' => 'cat-tech',
        'Lifestyle' => 'cat-life',
        'Sports' => 'cat-sport',
        'General' => 'cat-general',
    ];
    return $map[$category] ?? 'cat-general';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = '';
    foreach ($parts as $part) {
        if ($part !== '') {
            $letters .= strtoupper($part[0]);
        }
        if (strlen($letters) >= 2) {
            break;
        }
    }
    return $letters !== '' ? $letters : '?';
}
