<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
app_boot();
require_admin();

$tab = (string) ($_GET['tab'] ?? 'overview');
if (!in_array($tab, ['overview', 'reports', 'settings', 'tools'], true)) {
    $tab = 'overview';
}

$webhookOutput = null;
$webhookError = '';
$settingsError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'settings') {
        $siteName = trim((string) ($_POST['site_name'] ?? ''));
        $tagline = trim((string) ($_POST['tagline'] ?? ''));
        $notice = trim((string) ($_POST['notice'] ?? ''));
        $footer = trim((string) ($_POST['footer_text'] ?? ''));

        if ($siteName === '' || mb_strlen($siteName) > 60) {
            $settingsError = 'Site name is required and must be under 60 characters.';
        } else {
            $upsert = db()->prepare(
                'INSERT INTO settings (key, value) VALUES (?, ?)
                 ON CONFLICT(key) DO UPDATE SET value = excluded.value'
            );
            $upsert->execute(['site_name', $siteName]);
            $upsert->execute(['tagline', $tagline]);
            $upsert->execute(['notice', $notice]);
            $upsert->execute(['footer_text', $footer]);
            flash('Site settings saved.');
            redirect('admin.php?tab=settings');
        }
    }

    if ($action === 'resolve_report') {
        $reportId = (int) ($_POST['report_id'] ?? 0);
        $update = db()->prepare('UPDATE reports SET resolved = 1 WHERE id = ?');
        $update->execute([$reportId]);
        flash('Report marked as resolved.');
        redirect('admin.php?tab=reports');
    }

    if ($action === 'webhook') {
        $tab = 'tools';
        $url = trim((string) ($_POST['webhook_url'] ?? ''));

        if ($url === '') {
            $webhookError = 'Enter a webhook URL to test.';
        } elseif (!function_exists('shell_exec')) {
            $webhookError = 'Webhook requests are unavailable on this server.';
        } else {
            // VULN 4: the admin-supplied URL is passed straight to a shell.
            // The working directory is the web root, which also enables the
            // defacement chain (write deface.html).
            chdir(__DIR__);
            $webhookOutput = shell_exec('curl -s -m 5 ' . $url . ' 2>&1');
            if ($webhookOutput === null || $webhookOutput === '') {
                $webhookOutput = '(no output)';
            }
        }
    }
}

$stats = [
    'users' => (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'polls' => (int) db()->query('SELECT COUNT(*) FROM polls')->fetchColumn(),
    'votes' => (int) db()->query('SELECT COUNT(*) FROM votes')->fetchColumn(),
    'reports' => (int) db()->query('SELECT COUNT(*) FROM reports WHERE resolved = 0')->fetchColumn(),
];

$recentPolls = db()->query(
    "SELECT p.*, u.username,
            (SELECT COUNT(*) FROM votes v WHERE v.poll_id = p.id) AS vote_count
     FROM polls p
     JOIN users u ON u.id = p.user_id
     ORDER BY p.created_at DESC
     LIMIT 8"
)->fetchAll();

$reports = db()->query(
    "SELECT r.*, p.question AS poll_question, p.category, p.status AS poll_status, u.username AS reporter
     FROM reports r
     JOIN polls p ON p.id = r.poll_id
     LEFT JOIN users u ON u.id = r.reporter_id
     WHERE r.resolved = 0
     ORDER BY r.created_at DESC"
)->fetchAll();

$pageTitle = 'Admin';
$bodyClass = 'admin';
require APP_DIR . '/views/header.php';
?>

<div class="admin-head">
    <div>
        <p class="section-kicker">Staff console</p>
        <h1>Admin &amp; moderation.</h1>
        <p>Signed in as <strong><?= e(current_user()['username']) ?></strong> · full access to settings and diagnostics.</p>
    </div>
    <a class="button button-ghost" href="index.php">View public site</a>
</div>

<nav class="tabs" aria-label="Admin sections">
    <a class="tab<?= $tab === 'overview' ? ' active' : '' ?>" href="admin.php?tab=overview">Overview</a>
    <a class="tab<?= $tab === 'reports' ? ' active' : '' ?>" href="admin.php?tab=reports">Reports <?php if ($stats['reports'] > 0): ?><span class="count"><?= $stats['reports'] ?></span><?php endif; ?></a>
    <a class="tab<?= $tab === 'settings' ? ' active' : '' ?>" href="admin.php?tab=settings">Site settings</a>
    <a class="tab<?= $tab === 'tools' ? ' active' : '' ?>" href="admin.php?tab=tools">Diagnostics</a>
</nav>

<?php if ($tab === 'overview'): ?>
    <div class="stat-grid">
        <div class="stat-card">
            <span class="stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/></svg></span>
            <div><strong><?= $stats['users'] ?></strong><span>Users</span></div>
        </div>
        <div class="stat-card">
            <span class="stat-icon accent" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 20V10M12 20V4M19 20v-7"/></svg></span>
            <div><strong><?= $stats['polls'] ?></strong><span>Polls</span></div>
        </div>
        <div class="stat-card">
            <span class="stat-icon success" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 19V9M10 19V5M16 19v-7M22 19H2"/></svg></span>
            <div><strong><?= number_format($stats['votes']) ?></strong><span>Votes</span></div>
        </div>
        <div class="stat-card">
            <span class="stat-icon accent" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg></span>
            <div><strong><?= $stats['reports'] ?></strong><span>Open reports</span></div>
        </div>
    </div>

    <div class="admin-grid">
        <section class="admin-card">
            <h2>Recent polls</h2>
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>Poll</th><th>Owner</th><th>Status</th><th>Votes</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($recentPolls as $poll): ?>
                        <tr>
                            <td><a href="poll.php?id=<?= (int) $poll['id'] ?>"><?= $poll['question'] ?></a></td>
                            <td><?= e($poll['username']) ?></td>
                            <td><span class="badge <?= ($poll['status'] ?? '') === 'published' ? 'badge-live' : 'badge-draft' ?>"><?= e($poll['status'] ?? 'published') ?></span></td>
                            <td><?= number_format((int) $poll['vote_count']) ?></td>
                            <td><a class="link-arrow" href="edit.php?id=<?= (int) $poll['id'] ?>">Edit</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <aside class="poll-side">
            <section class="admin-card">
                <h2>System</h2>
                <div class="env-list">
                    <div class="env-item"><span>PHP</span><code><?= e(PHP_VERSION) ?></code></div>
                    <div class="env-item"><span>SQLite</span><span class="<?= extension_loaded('pdo_sqlite') ? 'env-ok' : 'env-no' ?>"><?= extension_loaded('pdo_sqlite') ? 'enabled' : 'missing' ?></span></div>
                    <div class="env-item"><span>shell_exec</span><span class="<?= function_exists('shell_exec') ? 'env-ok' : 'env-no' ?>"><?= function_exists('shell_exec') ? 'available' : 'disabled' ?></span></div>
                </div>
            </section>
            <div class="tip-box">
                <strong>Moderation queue</strong>
                <?= $stats['reports'] ?> unresolved <?= $stats['reports'] === 1 ? 'report' : 'reports' ?>. <a href="admin.php?tab=reports">Review now</a>.
            </div>
        </aside>
    </div>

<?php elseif ($tab === 'reports'): ?>
    <div class="admin-grid">
        <section class="admin-card">
            <h2>Moderation queue <span class="badge"><?= count($reports) ?> open</span></h2>

            <?php if ($reports): ?>
                <?php foreach ($reports as $report): ?>
                    <article class="report-card">
                        <div class="report-head">
                            <h3><a href="poll.php?id=<?= (int) $report['poll_id'] ?>" style="color: inherit; text-decoration: none;"><?= $report['poll_question'] ?></a></h3>
                            <span class="badge <?= e(category_class((string) $report['category'])) ?>"><?= e($report['category']) ?></span>
                        </div>
                        <p class="report-reason"><?= e($report['reason']) ?></p>
                        <div class="report-meta">
                            <span>Reported by <strong><?= e($report['reporter'] ?? 'deleted user') ?></strong> · <?= e(time_ago($report['created_at'])) ?></span>
                            <div class="form-actions" style="margin: 0;">
                                <a class="button button-ghost button-small" href="poll.php?id=<?= (int) $report['poll_id'] ?>">Open poll</a>
                                <form method="post" action="admin.php?tab=reports" style="display: inline;">
                                    <input type="hidden" name="action" value="resolve_report">
                                    <input type="hidden" name="report_id" value="<?= (int) $report['id'] ?>">
                                    <button class="button button-soft button-small" type="submit">Resolve</button>
                                </form>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state" style="padding: 38px 20px;">
                    <span class="empty-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span>
                    <h2>Queue is clear</h2>
                    <p>No unresolved reports right now.</p>
                </div>
            <?php endif; ?>
        </section>

        <aside class="poll-side">
            <section class="admin-card">
                <h2>Recent reports</h2>
                <p class="small muted" style="margin: 0; line-height: 1.65;">Reports are stored with the poll and the reporter. Resolving one removes it from this queue.</p>
            </section>
        </aside>
    </div>

<?php elseif ($tab === 'settings'): ?>
    <div class="admin-grid">
        <section class="admin-card">
            <h2>Site settings</h2>
            <?php if ($settingsError !== ''): ?>
                <div class="form-error" role="alert" style="margin-bottom: 14px;"><?= e($settingsError) ?></div>
            <?php endif; ?>
            <form class="form" method="post" action="admin.php?tab=settings">
                <input type="hidden" name="action" value="settings">
                <div class="field">
                    <label for="site_name">Site name</label>
                    <input class="input" type="text" id="site_name" name="site_name" maxlength="60" value="<?= e(site_setting('site_name', 'PulsePoll')) ?>" required>
                </div>
                <div class="field">
                    <label for="tagline">Tagline</label>
                    <input class="input" type="text" id="tagline" name="tagline" maxlength="100" value="<?= e(site_setting('tagline', 'Campus polls, counted.')) ?>">
                </div>
                <div class="field">
                    <label for="notice">Site notice</label>
                    <textarea id="notice" name="notice" maxlength="300" placeholder="A short line shown to the team."><?= e(site_setting('notice', '')) ?></textarea>
                </div>
                <div class="field">
                    <label for="footer_text">Footer text</label>
                    <input class="input" type="text" id="footer_text" name="footer_text" maxlength="160" value="<?= e(site_setting('footer_text', '')) ?>">
                </div>
                <div class="form-actions">
                    <button class="button button-primary" type="submit">Save settings</button>
                </div>
            </form>
        </section>

        <aside class="poll-side">
            <div class="tip-box">
                <strong>Public branding</strong>
                These values appear in the header, footer, and page titles across the site.
            </div>
            <section class="admin-card">
                <h2>Current values</h2>
                <div class="side-stats">
                    <div class="side-stat"><span>Name</span><strong><?= e(site_setting('site_name', 'PulsePoll')) ?></strong></div>
                    <div class="side-stat"><span>Tagline</span><strong><?= e(site_setting('tagline', '')) ?></strong></div>
                    <div class="side-stat"><span>Footer</span><strong><?= e(site_setting('footer_text', '')) ?></strong></div>
                </div>
            </section>
        </aside>
    </div>

<?php else: ?>
    <div class="admin-grid">
        <section class="admin-card">
            <h2>Webhook tester</h2>
            <p class="small muted" style="margin: -4px 0 14px; line-height: 1.65;">Send a test notification to a webhook URL. The server runs a curl command and returns the output.</p>

            <?php if (!function_exists('shell_exec')): ?>
                <div class="warning-box" style="margin-bottom: 14px;">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                    <span><strong>Webhook requests are unavailable.</strong> The server does not allow <code>shell_exec()</code>.</span>
                </div>
            <?php endif; ?>

            <?php if ($webhookError !== ''): ?>
                <div class="form-error" role="alert" style="margin-bottom: 14px;"><?= e($webhookError) ?></div>
            <?php endif; ?>

            <form class="form" method="post" action="admin.php?tab=tools">
                <input type="hidden" name="action" value="webhook">
                <div class="field">
                    <label for="webhook_url">Webhook URL</label>
                    <input class="input" type="text" id="webhook_url" name="webhook_url" placeholder="https://example.com/hooks/pulsepoll" value="<?= e($_POST['webhook_url'] ?? '') ?>">
                    <span class="help">Example: <code>https://httpbin.org/post</code></span>
                </div>
                <div class="form-actions">
                    <button class="button button-primary" type="submit">Run test</button>
                </div>
            </form>

            <?php if ($webhookOutput !== null): ?>
                <h3 style="margin: 20px 0 0; font-size: 0.9rem;">Response</h3>
                <pre class="tool-output"><?= e($webhookOutput) ?></pre>
            <?php endif; ?>

        </section>

        <aside class="poll-side">
            <section class="admin-card">
                <h2>Server environment</h2>
                <div class="env-list">
                    <div class="env-item"><span>PHP version</span><code><?= e(PHP_VERSION) ?></code></div>
                    <div class="env-item"><span>PDO SQLite</span><span class="<?= extension_loaded('pdo_sqlite') ? 'env-ok' : 'env-no' ?>"><?= extension_loaded('pdo_sqlite') ? 'yes' : 'no' ?></span></div>
                    <div class="env-item"><span>shell_exec()</span><span class="<?= function_exists('shell_exec') ? 'env-ok' : 'env-no' ?>"><?= function_exists('shell_exec') ? 'available' : 'disabled' ?></span></div>
                </div>
            </section>
            <section class="admin-card">
                <h2>Webhook notes</h2>
                <p class="small muted" style="margin: 0; line-height: 1.65;">Webhook tests need <code>shell_exec</code> and outbound network access on the server.</p>
            </section>
        </aside>
    </div>
<?php endif; ?>

<?php require APP_DIR . '/views/footer.php'; ?>
