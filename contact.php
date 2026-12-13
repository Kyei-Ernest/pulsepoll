<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
app_boot();

$pageTitle = 'Contact';
require APP_DIR . '/views/header.php';
?>
<div class="static-page">
    <p class="section-kicker">Contact</p>
    <h1>Talk to the team.</h1>
    <p class="lead">Questions, a broken poll, or a moderation issue? Start here.</p>

    <h2>Moderation</h2>
    <p>Use the <strong>Report this poll</strong> link on any poll. Reports go to the admin moderation queue, where they can be reviewed and resolved.</p>

    <h2>Email</h2>
    <p><a href="mailto:hello@pulsepoll.test">hello@pulsepoll.test</a></p>

    <h2>Account questions</h2>
    <p>For help with signing in, creating a poll, or closing an account, email the address above with the username on the account.</p>
</div>
<?php require APP_DIR . '/views/footer.php'; ?>
