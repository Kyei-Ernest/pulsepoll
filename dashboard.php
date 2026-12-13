<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
app_boot();
require_login();

$user = current_user();
$pdo = db();

$stmt = $pdo->prepare(
    'SELECT p.*,
            (SELECT COUNT(*) FROM votes v WHERE v.poll_id = p.id) AS vote_count
     FROM polls p
     WHERE p.user_id = ?
     ORDER BY p.created_at DESC'
);
$stmt->execute([$user['id']]);
$myPolls = $stmt->fetchAll();

$votesStmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM votes v
     JOIN polls p ON p.id = v.poll_id
     WHERE p.user_id = ?'
);
$votesStmt->execute([$user['id']]);
$votesReceived = (int) $votesStmt->fetchColumn();

$openPolls = 0;
foreach ($myPolls as $poll) {
    if (($poll['status'] ?? 'published') === 'published' && !is_poll_closed($poll)) {
        $openPolls++;
    }
}

$reportsStmt = $pdo->prepare(
    'SELECT COUNT(*)
     FROM reports r
     JOIN polls p ON p.id = r.poll_id
     WHERE p.user_id = ? AND r.resolved = 0'
);
$reportsStmt->execute([$user['id']]);
$openReports = (int) $reportsStmt->fetchColumn();

$analyticsStmt = $pdo->prepare(
    "SELECT date(v.created_at) AS day, COUNT(*) AS total
     FROM votes v
     JOIN polls p ON p.id = v.poll_id
     WHERE p.user_id = ? AND v.created_at >= date('now', '-6 days')
     GROUP BY day"
);
$analyticsStmt->execute([$user['id']]);
$analyticsRows = [];
foreach ($analyticsStmt->fetchAll() as $row) {
    $analyticsRows[$row['day']] = (int) $row['total'];
}

$days = [];
for ($i = 6; $i >= 0; $i--) {
    $key = date('Y-m-d', strtotime('-' . $i . ' days'));
    $days[] = [
        'label' => date('D', strtotime($key)),
        'total' => $analyticsRows[$key] ?? 0,
    ];
}
$maxDay = max(1, max(array_map(static fn (array $day): int => $day['total'], $days)));

$pageTitle = 'Dashboard';
require APP_DIR . '/views/header.php';
?>

<div class="dashboard-head">
    <div class="user-hero">
        <span class="avatar"><?= e(initials($user['username'])) ?></span>
        <div>
            <h1>Hi, <?= e($user['username']) ?>.</h1>
            <p>Your polls, your numbers, and the questions still waiting for an answer.</p>
        </div>
    </div>
    <div class="hero-actions">
        <?php if (is_admin()): ?><a class="button button-ghost" href="admin.php">Admin console</a><?php endif; ?>
        <a class="button button-primary" href="create.php">+ New poll</a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M5 20V10M12 20V4M19 20v-7"/></svg>
        </span>
        <div><strong><?= count($myPolls) ?></strong><span>Polls created</span></div>
    </div>
    <div class="stat-card">
        <span class="stat-icon accent" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M4 19V9M10 19V5M16 19v-7M22 19H2"/></svg>
        </span>
        <div><strong><?= number_format($votesReceived) ?></strong><span>Votes received</span></div>
    </div>
    <div class="stat-card">
        <span class="stat-icon success" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M4 8h16v12H4z"/><path d="M8 8V5h8v3"/><path d="m9 14 2 2 4-5"/></svg>
        </span>
        <div><strong><?= $openPolls ?></strong><span>Open polls</span></div>
    </div>
    <div class="stat-card">
        <span class="stat-icon accent" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
        </span>
        <div><strong><?= $openReports ?></strong><span>Open reports</span></div>
    </div>
</div>

<div class="dash-grid">
    <section class="panel">
        <div class="panel-head">
            <h2>Your polls</h2>
            <a class="link-arrow" href="create.php">New poll</a>
        </div>

        <?php if ($myPolls): ?>
            <div class="manage-list">
                <?php foreach ($myPolls as $poll): ?>
                    <?php $isClosed = is_poll_closed($poll); ?>
                    <div class="manage-row">
                        <div class="manage-main">
                            <div class="card-top">
                                <span class="badge <?= e(category_class((string) $poll['category'])) ?>"><?= e($poll['category']) ?></span>
                                <?php if (($poll['status'] ?? 'published') !== 'published'): ?><span class="badge badge-draft">Draft</span><?php endif; ?>
                                <?php if ($isClosed): ?><span class="badge badge-closed">Closed</span><?php endif; ?>
                            </div>
                            <h3><a href="poll.php?id=<?= (int) $poll['id'] ?>"><?= $poll['question'] ?></a></h3>
                            <div class="manage-meta">
                                <span><?= number_format((int) $poll['vote_count']) ?> votes</span>
                                <span>·</span>
                                <span><?= e(time_ago($poll['created_at'])) ?></span>
                                <?php if ($poll['close_at']): ?><span>· closes <?= e(format_date((string) $poll['close_at'])) ?></span><?php endif; ?>
                            </div>
                        </div>
                        <div class="manage-actions">
                            <a class="button button-ghost" href="poll.php?id=<?= (int) $poll['id'] ?>">View</a>
                            <a class="button button-ghost" href="edit.php?id=<?= (int) $poll['id'] ?>">Edit</a>
                            <?php if (!$isClosed): ?>
                                <a class="button button-ghost" href="close.php?id=<?= (int) $poll['id'] ?>" data-confirm="Close this poll?">Close</a>
                            <?php endif; ?>
                            <a class="button button-danger" href="delete.php?id=<?= (int) $poll['id'] ?>" data-confirm="Delete this poll and all its votes? This cannot be undone.">Delete</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state" style="padding: 34px 20px;">
                <span class="empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M5 20V10M12 20V4M19 20v-7"/></svg>
                </span>
                <h2>No polls yet</h2>
                <p>Your first question is one sentence away.</p>
                <a class="button button-primary" href="create.php">Create a poll</a>
            </div>
        <?php endif; ?>
    </section>

    <aside class="poll-side">
        <section class="panel">
            <div class="panel-head">
                <h2>Last 7 days</h2>
                <span class="badge">Votes</span>
            </div>
            <div class="analytics">
                <?php foreach ($days as $day): ?>
                    <?php $width = (int) round(($day['total'] / $maxDay) * 100); ?>
                    <div class="chart-row">
                        <span><?= e($day['label']) ?></span>
                        <div class="chart-track"><div class="chart-fill" style="width: <?= max(2, $width) ?>%"></div></div>
                        <strong><?= $day['total'] ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if ($votesReceived === 0): ?>
                <p class="small muted" style="margin: 14px 0 0;">No votes yet. Share a poll link to start the chart.</p>
            <?php endif; ?>
        </section>

        <div class="tip-box">
            <strong>Share early</strong>
            A poll gets most of its votes in the first hour. Drop the link in the group chat, not just the dashboard.
        </div>

        <section class="side-card">
            <h3>Need the numbers?</h3>
            <p class="small muted" style="margin: 0 0 11px; line-height: 1.65;">Open any poll and export a CSV of the current result.</p>
            <a class="button button-ghost button-small button-block" href="search.php?q=">Browse all polls</a>
        </section>
    </aside>
</div>

<?php require APP_DIR . '/views/footer.php'; ?>
