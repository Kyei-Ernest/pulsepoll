<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
app_boot();

$pageTitle = 'Privacy';
require APP_DIR . '/views/header.php';
?>
<div class="static-page">
    <p class="section-kicker">Privacy</p>
    <h1>What PulsePoll keeps.</h1>
    <p class="lead">A short version of the data the app stores and why it needs it.</p>

    <h2>Account data</h2>
    <p>When you sign up, the app stores your username, email address, password, role, and the date the account was created. This lets you sign in and manage the polls you create.</p>

    <h2>Votes</h2>
    <p>Each vote stores the poll, the chosen option, an optional signed-in user id, a browser token, and a timestamp. Anonymous votes do not require an account.</p>

    <h2>Cookies</h2>
    <ul>
        <li>A session cookie keeps you signed in.</li>
        <li>A <code>voted_&lt;poll&gt;</code> cookie remembers which polls this browser has voted in.</li>
        <li>A <code>voter_id</code> cookie identifies an anonymous browser.</li>
        <li>A theme preference is stored in <code>localStorage</code>.</li>
    </ul>

    <h2>Reports</h2>
    <p>Reports include the poll, the reporter, the reason, and a timestamp. Admins can resolve reports from the moderation queue.</p>

    <h2>Questions</h2>
    <p>If you want data removed or have a question about the site, use the details on the <a href="contact.php">contact page</a>.</p>
</div>
<?php require APP_DIR . '/views/footer.php'; ?>
