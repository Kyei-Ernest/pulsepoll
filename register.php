<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
app_boot();

if (current_user()) {
    redirect('dashboard.php');
}

$error = '';
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');

    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
        $error = 'Username must be 3–30 characters and use letters, numbers, or underscores.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'The two passwords do not match.';
    } else {
        $exists = db()->prepare('SELECT COUNT(*) FROM users WHERE username = ? OR email = ?');
        $exists->execute([$username, $email]);

        if ((int) $exists->fetchColumn() > 0) {
            $error = 'That username or email is already registered.';
        } else {
            $insert = db()->prepare(
                'INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)'
            );
            $insert->execute([$username, $email, $password, 'user']);
            $id = (int) db()->lastInsertId();

            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => $id,
                'username' => $username,
                'email' => $email,
                'role' => 'user',
            ];

            flash('Your account is ready. Start a poll.');
            redirect('dashboard.php');
        }
    }
}

$pageTitle = 'Sign up';
$bodyClass = 'auth';
require APP_DIR . '/views/header.php';
?>

<div class="auth-wrap">
    <div class="auth-page">
        <section class="auth-card">
            <h1>Make an account.</h1>
            <p class="auth-sub">Publish polls and keep the results in one place.</p>

            <?php if ($error !== ''): ?>
                <div class="form-error" role="alert" style="margin-bottom: 15px;"><?= e($error) ?></div>
            <?php endif; ?>

            <form class="form" method="post" action="register.php">
                <div class="field">
                    <label for="username">Username</label>
                    <input class="input" type="text" id="username" name="username" value="<?= e($username) ?>" autocomplete="username" minlength="3" maxlength="30" required autofocus>
                    <span class="help">Letters, numbers, and underscores.</span>
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input class="input" type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="password">Password</label>
                        <input class="input" type="password" id="password" name="password" autocomplete="new-password" minlength="6" required>
                    </div>
                    <div class="field">
                        <label for="confirm">Confirm password</label>
                        <input class="input" type="password" id="confirm" name="confirm" autocomplete="new-password" minlength="6" required>
                    </div>
                </div>
                <div class="form-actions">
                    <button class="button button-primary" type="submit">Create account</button>
                    <a class="button button-ghost" href="login.php">I already have one</a>
                </div>
            </form>
        </section>

        <aside class="auth-aside">
            <div>
                <p class="section-kicker">Three steps</p>
                <h2>Ask. Share. Count.</h2>
                <p>Write the question, send one link, and let the votes come in. Drafts stay private until you publish.</p>
            </div>
            <div class="auth-points">
                <div class="auth-point"><span>1</span> Write the question</div>
                <div class="auth-point"><span>2</span> Share the link</div>
                <div class="auth-point"><span>3</span> Read the result</div>
            </div>
            <p class="small muted" style="margin: 0;">By creating an account you agree to the <a href="privacy.php">privacy note</a>.</p>
        </aside>
    </div>
</div>

<?php require APP_DIR . '/views/footer.php'; ?>
