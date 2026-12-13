<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
app_boot();

$pageTitle = 'About';
require APP_DIR . '/views/header.php';
?>
<div class="static-page">
    <p class="section-kicker">About PulsePoll</p>
    <h1>A plain polling tool for a noisy campus.</h1>
    <p class="lead">PulsePoll keeps one question, a few answers, and a clear result in one place — for classes, teams, and group chats.</p>

    <h2>Why it exists</h2>
    <p>Most decisions in a class, team, or community get made in a group chat nobody can scroll back through. A poll puts one question, a few answers, and a visible result in one place.</p>

    <h2>What you can do</h2>
    <ul>
        <li>Create single-choice or multiple-choice polls with 2–10 options.</li>
        <li>Share a link or a QR code and collect anonymous votes.</li>
        <li>Hide results until someone votes, or keep them live.</li>
        <li>Close a poll, export a CSV, and keep an audit trail of reports.</li>
    </ul>

    <h2>How it works</h2>
    <p>Make an account, write the question, and send the link where the conversation is already happening. Results update as votes arrive, and you can close the poll whenever you have the answer you need.</p>
</div>
<?php require APP_DIR . '/views/footer.php'; ?>
