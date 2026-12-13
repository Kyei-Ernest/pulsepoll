<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

if (!LAB_ENABLED) {
    http_response_code(403);
    exit('This site is temporarily unavailable.');
}

if (LAB_GATE_PASSWORD_HASH === '') {
    redirect('index.php');
}

if (isset($_GET['lock'])) {
    unset($_SESSION['lab_gate']);
    session_regenerate_id(true);
    redirect('gate.php');
}

if (!empty($_SESSION['lab_gate'])) {
    redirect('index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string) ($_POST['password'] ?? '');

    if (LAB_GATE_PASSWORD_HASH !== '' && password_verify($password, LAB_GATE_PASSWORD_HASH)) {
        session_regenerate_id(true);
        $_SESSION['lab_gate'] = true;
        $return = $_SESSION['gate_return'] ?? 'index.php';
        unset($_SESSION['gate_return']);

        if (!is_string($return) || $return === '' || str_starts_with($return, '//') || preg_match('#^[a-z][a-z0-9+.-]*:#i', $return)) {
            $return = 'index.php';
        }

        redirect($return);
    }

    $error = 'That password did not match. Try again.';
    usleep(450000);
}
?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Private access · PulsePoll</title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="gate-body">
<main class="gate-card">
    <div class="gate-brand">
        <span class="brand-mark" aria-hidden="true">
            <svg viewBox="0 0 32 32"><path d="M5 12h22v15H5z" fill="none" stroke="currentColor" stroke-width="2.2"/><path d="M10.5 12V7h11v5" fill="none" stroke="currentColor" stroke-width="2.2"/><path d="m11 19 3.5 3.5L23 14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="square"/></svg>
        </span>
        <span class="brand-text">
            <strong>PulsePoll</strong>
            <small>Private access</small>
        </span>
    </div>

    <h1>Enter the access code.</h1>
    <p>This site is private. Use the code shared with you to continue.</p>

    <div class="warning-box">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
        <span><strong>Access is by invitation.</strong> Do not share this link or the access code.</span>
    </div>

    <?php if ($error !== ''): ?>
        <div class="form-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form class="form" method="post" action="gate.php" style="margin-top: 14px;">
        <div class="field">
            <label for="password">Presentation password</label>
            <input class="input" type="password" id="password" name="password" autocomplete="current-password" autofocus required>
        </div>
        <button class="button button-primary button-block" type="submit">Continue</button>
    </form>

    <p class="gate-footer">
        <a href="index.php">PulsePoll</a><br>
        The site stays locked until the presentation password is entered.
    </p>
</main>
<script src="assets/app.js"></script>
</body>
</html>
