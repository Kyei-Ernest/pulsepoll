<?php
declare(strict_types=1);
$user = current_user();
$siteName = site_setting('site_name', 'PulsePoll');
$tagline = site_setting('tagline', 'Campus polls, counted.');
$flash = take_flash();
$currentPage = basename((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH));
if ($currentPage === '') {
    $currentPage = 'index.php';
}
$navClass = static fn (array $pages): string => in_array($currentPage, $pages, true) ? ' class="is-active"' : '';
?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e($tagline) ?>">
    <title><?= e(($pageTitle ?? 'Home') . ' · ' . $siteName) ?></title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="<?= e($bodyClass ?? '') ?>">
<header class="site-header">
    <div class="container nav-wrap">
        <a class="brand" href="index.php" aria-label="<?= e($siteName) ?> home">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 32 32" role="img">
                    <path d="M5 12h22v15H5z" fill="none" stroke="currentColor" stroke-width="2.2"/>
                    <path d="M10.5 12V7h11v5" fill="none" stroke="currentColor" stroke-width="2.2"/>
                    <path d="m11 19 3.5 3.5L23 14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="square"/>
                </svg>
            </span>
            <span class="brand-text">
                <strong><?= e($siteName) ?></strong>
                <small><?= e($tagline) ?></small>
            </span>
        </a>

        <nav class="main-nav" aria-label="Main navigation">
            <a href="index.php"<?= $navClass(['index.php', 'poll.php']) ?>>Polls</a>
            <a href="search.php?q="<?= $navClass(['search.php']) ?>>Browse</a>
            <a href="create.php"<?= $navClass(['create.php']) ?>>Create</a>
            <?php if ($user): ?>
                <a href="dashboard.php"<?= $navClass(['dashboard.php', 'edit.php']) ?>>Dashboard</a>
                <?php if (is_admin()): ?>
                    <a href="admin.php"<?= $navClass(['admin.php']) ?>>Admin</a>
                <?php endif; ?>
            <?php else: ?>
                <a class="nav-login-mobile<?= $currentPage === 'login.php' ? ' is-active' : '' ?>" href="login.php">Log in</a>
            <?php endif; ?>
        </nav>

        <form class="nav-search" action="search.php" method="get" role="search">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg>
            <input type="search" name="q" placeholder="Search polls" aria-label="Search polls" value="<?= e((string) ($_GET['q'] ?? '')) ?>">
        </form>

        <div class="nav-actions">
            <button class="icon-button theme-toggle" type="button" data-theme-toggle aria-label="Toggle dark mode">
                <svg class="sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"></path></svg>
                <svg class="moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.8A8.5 8.5 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z"></path></svg>
            </button>

            <?php if ($user): ?>
                <details class="user-menu">
                    <summary>
                        <span class="avatar"><?= e(initials($user['username'])) ?></span>
                        <span class="user-name"><?= e($user['username']) ?></span>
                    </summary>
                    <div class="user-dropdown">
                        <a href="dashboard.php">My polls</a>
                        <a href="create.php">New poll</a>
                        <?php if (is_admin()): ?><a href="admin.php">Admin console</a><?php endif; ?>
                        <a href="logout.php">Log out</a>
                    </div>
                </details>
            <?php else: ?>
                <a class="button button-ghost button-small" href="login.php">Log in</a>
                <a class="button button-primary button-small" href="register.php">Sign up</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<?php if ($flash): ?>
    <div class="container flash-wrap">
        <div class="flash flash-<?= e($flash['type']) ?>" role="status">
            <?= e($flash['message']) ?>
        </div>
    </div>
<?php endif; ?>

<main class="container page">
