<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
app_boot();

http_response_code(404);
$pageTitle = 'Not found';
require APP_DIR . '/views/header.php';
?>
<section class="not-found">
    <div class="code">404</div>
    <h1>Page not found.</h1>
    <p>The link may be old, the poll may be gone, or the URL has a typo. The rest of the polls are still here.</p>
    <div class="hero-actions" style="justify-content: center;">
        <a class="button button-primary" href="index.php">Explore polls</a>
        <a class="button button-ghost" href="search.php?q=">Search</a>
    </div>
</section>
<?php require APP_DIR . '/views/footer.php'; ?>
