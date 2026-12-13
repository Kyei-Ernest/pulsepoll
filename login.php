<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
app_boot();

if (current_user()) {
    redirect('dashboard.php');
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (($_SESSION['login_attempts'] ?? 0) >= 8) {
        $error = 'Too many attempts in this session. Wait a moment and try again.';
    } else {
        try {
            // VULN 1: user input is concatenated directly into the SQL query.
            $sql = "SELECT * FROM users WHERE username = '$username' AND password = '$password'";
            $user = db()->query($sql)->fetch();

            if ($user) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (int) $user['id'],
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                ];
                unset($_SESSION['login_attempts']);

                $after = $_SESSION['after_login'] ?? 'dashboard.php';
                unset($_SESSION['after_login']);
                if (!is_string($after) || $after === '' || str_starts_with($after, '//') || preg_match('#^[a-z][a-z0-9+.-]*:#i', $after)) {
                    $after = 'dashboard.php';
                }
                flash('Welcome back, ' . $user['username'] . '.');
                redirect($after);
            }

            $_SESSION['login_attempts'] = (int) ($_SESSION['login_attempts'] ?? 0) + 1;
            $error = 'Those credentials did not match an account.';
        } catch (PDOException $exception) {
            $error = 'The login query failed. Check the syntax and try again.';
        }
    }
}

$pageTitle = 'Log in';
$bodyClass = 'auth';
require APP_DIR . '/views/header.php';
?>

<div class="auth-wrap">
    <div class="auth-page">
        <section class="auth-card">
            <h1>Log in.</h1>
            <p class="auth-sub">Pick up your polls, drafts, and results.</p>

            <?php if ($error !== ''): ?>
                <div class="form-error" role="alert" style="margin-bottom: 15px;"><?= e($error) ?></div>
            <?php endif; ?>

            <form class="form" method="post" action="login.php">
                <div class="field">
                    <label for="username">Username</label>
                    <input class="input" type="text" id="username" name="username" value="<?= e($username) ?>" autocomplete="username" required autofocus>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input class="input" type="password" id="password" name="password" autocomplete="current-password" required>
                </div>
                <div class="form-actions">
                    <button class="button button-primary" type="submit">Log in</button>
                    <a class="button button-ghost" href="register.php">Create an account</a>
                </div>
            </form>

        </section>

        <aside class="auth-aside">
            <div>
                <p class="section-kicker">Voting is public</p>
                <h2>The count, without the noise.</h2>
                <p>Anyone with the link can vote. An account is only needed to make and manage polls.</p>
            </div>
            <div class="auth-points">
                <div class="auth-point"><span>✓</span> Live percentages after every vote</div>
                <div class="auth-point"><span>✓</span> Anonymous or signed-in voting</div>
                <div class="auth-point"><span>✓</span> Share links, QR codes, CSV exports</div>
            </div>
        </aside>
    </div>
</div>

<?php require APP_DIR . '/views/footer.php'; ?>
