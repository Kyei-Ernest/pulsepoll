<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
app_boot();
require_login();

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM polls WHERE id = ?');
$stmt->execute([$id]);
$poll = $stmt->fetch();

if (!$poll) {
    flash('That poll does not exist.', 'error');
    redirect('index.php');
}

$error = '';
$reason = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reason = trim((string) ($_POST['reason'] ?? ''));
    if (mb_strlen($reason) < 5) {
        $error = 'Tell the moderator what is wrong (at least 5 characters).';
    } elseif (mb_strlen($reason) > 500) {
        $error = 'Keep the report under 500 characters.';
    } else {
        $insert = db()->prepare(
            'INSERT INTO reports (poll_id, reporter_id, reason) VALUES (?, ?, ?)'
        );
        $insert->execute([$id, current_user()['id'], $reason]);
        flash('Report sent to the moderators. Thank you.');
        redirect('poll.php?id=' . $id);
    }
}

$pageTitle = 'Report poll';
require APP_DIR . '/views/header.php';
?>

<div class="poll-layout" style="padding-top: 16px;">
    <section class="poll-main">
        <p class="section-kicker">Trust &amp; safety</p>
        <h1 style="margin: 0 0 5px; font-family: var(--font-display); font-size: clamp(1.9rem, 4vw, 2.6rem); font-weight: 600; letter-spacing: -.045em;">Report a poll.</h1>
        <p class="muted" style="margin: 0 0 20px; font-size: 13px;">Flag biased wording, unsafe content, or an option that breaks the rules. A moderator will review it.</p>

        <div class="report-card" style="margin-bottom: 18px;">
            <div class="card-top">
                <span class="badge <?= e(category_class((string) $poll['category'])) ?>"><?= e($poll['category']) ?></span>
            </div>
            <h3 style="margin: 8px 0 4px;"><?= $poll['question'] ?></h3>
            <p class="small muted" style="margin: 0;">Poll #<?= $id ?> · started by a community member</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="form-error" role="alert" style="margin-bottom: 15px;"><?= e($error) ?></div>
        <?php endif; ?>

        <form class="form" method="post" action="report.php?id=<?= $id ?>">
            <div class="field">
                <label for="reason">What should the moderator know?</label>
                <textarea id="reason" name="reason" maxlength="500" required placeholder="e.g. The wording pushes one answer, or an option contains spam."><?= e($reason) ?></textarea>
                <span class="help">Reports are visible to admins in the moderation queue.</span>
            </div>
            <div class="form-actions">
                <button class="button button-primary" type="submit">Send report</button>
                <a class="button button-ghost" href="poll.php?id=<?= $id ?>">Cancel</a>
            </div>
        </form>
    </section>

    <aside class="poll-side">
        <div class="tip-box">
            <strong>What happens next?</strong>
            A moderator reviews the poll and can close or remove it. Reports are not shown publicly.
        </div>
        <a class="button button-ghost button-block" href="poll.php?id=<?= $id ?>">Back to poll</a>
    </aside>
</div>

<?php require APP_DIR . '/views/footer.php'; ?>
