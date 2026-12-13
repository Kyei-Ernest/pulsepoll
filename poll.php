<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
app_boot();

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare(
    'SELECT p.*, u.username
     FROM polls p
     JOIN users u ON u.id = p.user_id
     WHERE p.id = ?'
);
$stmt->execute([$id]);
$poll = $stmt->fetch();

if (!$poll) {
    http_response_code(404);
    $pageTitle = 'Poll not found';
    require APP_DIR . '/views/header.php';
    ?>
    <section class="not-found">
        <div class="code">404</div>
        <h1>That poll does not exist.</h1>
        <p>The link may be wrong, or the poll may have been deleted. Go back to the poll list.</p>
        <a class="button button-primary" href="index.php">Back to the polls</a>
    </section>
    <?php
    require APP_DIR . '/views/footer.php';
    exit;
}

$closed = is_poll_closed($poll);
$voted = has_voted($id);
$options = poll_options_with_counts($id);
$totalVotes = array_sum(array_map(static fn (array $option): int => (int) $option['votes'], $options));
$maxVotes = $options ? max(array_map(static fn (array $option): int => (int) $option['votes'], $options)) : 0;
$canManage = current_user() && ((int) current_user()['id'] === (int) $poll['user_id'] || is_admin());
$showResults = !(int) $poll['hide_results'] || $voted || $closed || $canManage || ($poll['status'] ?? 'published') !== 'published';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vote'])) {
    if ($poll['status'] !== 'published') {
        flash('Draft polls cannot collect votes.', 'error');
        redirect('poll.php?id=' . $id);
    }

    if ($closed) {
        flash('Voting is closed for this poll.', 'error');
        redirect('poll.php?id=' . $id);
    }

    if ($voted) {
        flash('This browser has already voted in this poll.', 'error');
        redirect('poll.php?id=' . $id);
    }

    $selected = $_POST['option'] ?? [];
    if (!is_array($selected)) {
        $selected = [$selected];
    }
    $selected = array_values(array_unique(array_filter(array_map('intval', $selected))));

    $validIds = array_map(static fn (array $option): int => (int) $option['id'], $options);
    $selected = array_values(array_intersect($selected, $validIds));

    if ($selected === []) {
        flash('Choose at least one option before submitting.', 'error');
        redirect('poll.php?id=' . $id);
    }

    if (!(int) $poll['multiple'] && count($selected) > 1) {
        flash('This poll accepts a single choice.', 'error');
        redirect('poll.php?id=' . $id);
    }

    $voterToken = $_COOKIE['voter_id'] ?? bin2hex(random_bytes(8));
    setcookie('voter_id', $voterToken, [
        'expires' => time() + 31536000,
        'path' => '/',
        'httponly' => false,
        'samesite' => 'Lax',
    ]);

    $insertVote = db()->prepare(
        'INSERT INTO votes (poll_id, option_id, user_id, voter_token) VALUES (?, ?, ?, ?)'
    );
    $userId = current_user()['id'] ?? null;

    db()->beginTransaction();
    try {
        foreach ($selected as $optionId) {
            $insertVote->execute([$id, $optionId, $userId, $voterToken]);
        }
        db()->commit();
    } catch (Throwable $exception) {
        db()->rollBack();
        flash('The vote could not be saved. Try again.', 'error');
        redirect('poll.php?id=' . $id);
    }

    // VULN (extra): the one-vote rule is a cookie check only. Clear the cookie
    // (or use a fresh browser) and the server accepts another vote.
    mark_voted($id);
    flash('Vote recorded. Thanks for weighing in.');
    redirect('poll.php?id=' . $id . '&voted=1');
}

$pageTitle = 'Poll';
$bodyClass = 'poll-page';
require APP_DIR . '/views/header.php';
$shareUrl = poll_url($id);
?>

<nav class="breadcrumbs" aria-label="Breadcrumb">
    <a href="index.php">Explore</a>
    <span aria-hidden="true">/</span>
    <a href="search.php?q=&amp;category=<?= urlencode((string) $poll['category']) ?>"><?= e($poll['category']) ?></a>
    <span aria-hidden="true">/</span>
    <span>Poll #<?= $id ?></span>
</nav>

<div class="poll-layout">
    <article class="poll-main">
        <header class="poll-header">
            <div class="card-top">
                <span class="badge <?= e(category_class((string) $poll['category'])) ?>"><?= e($poll['category']) ?></span>
                <?php if ((int) $poll['multiple']): ?><span class="badge">Multiple choice</span><?php endif; ?>
                <?php if (($poll['status'] ?? 'published') !== 'published'): ?><span class="badge badge-draft">Draft</span><?php endif; ?>
                <?php if ($closed): ?><span class="badge badge-closed">Closed</span><?php endif; ?>
            </div>

            <h1 class="poll-title"><?= $poll['question'] ?></h1>
            <p class="poll-description"><?= $poll['description'] ?></p>

            <div class="poll-byline">
                <span class="avatar"><?= e(initials((string) $poll['username'])) ?></span>
                <span>Started by <strong><?= e($poll['username']) ?></strong> · <?= e(time_ago($poll['created_at'])) ?> · <?= number_format($totalVotes) ?> <?= $totalVotes === 1 ? 'vote' : 'votes' ?></span>
            </div>
        </header>

        <?php if (($poll['status'] ?? 'published') !== 'published'): ?>
            <div class="warning-box" style="margin-top: 20px;">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                <span><strong>Internal draft.</strong> This poll is not published to the public list and cannot collect votes yet.</span>
            </div>
        <?php endif; ?>

        <section class="vote-area" aria-labelledby="vote-heading">
            <?php if ($closed): ?>
                <div class="voted-note" style="margin-bottom: 17px;">
                    <svg viewBox="0 0 24 24"><path d="M12 8v5M12 16h.01"/><circle cx="12" cy="12" r="9"/></svg>
                    Voting closed<?= $poll['close_at'] ? ' on ' . e(format_date((string) $poll['close_at'])) : '' ?>.
                </div>
            <?php elseif ($voted): ?>
                <div class="voted-note" style="margin-bottom: 17px;">
                    <svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg>
                    You voted in this poll. Results are below.
                </div>
            <?php endif; ?>

            <?php if (!$closed && !$voted && ($poll['status'] ?? 'published') === 'published'): ?>
                <div class="results-head">
                    <div>
                        <h2 id="vote-heading">Cast your vote</h2>
                        <p class="vote-hint">
                            <?php if ((int) $poll['hide_results']): ?>
                                Results are hidden until you vote<?= (int) $poll['multiple'] ? '. Choose one or more options.' : '.' ?>
                            <?php else: ?>
                                Pick your answer<?= (int) $poll['multiple'] ? ' (one or more)' : '' ?>. Results are visible below.
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                <form class="vote-form" method="post" action="poll.php?id=<?= $id ?>" data-vote-form>
                    <?php foreach ($options as $option): ?>
                        <label class="option-row">
                            <input type="<?= (int) $poll['multiple'] ? 'checkbox' : 'radio' ?>" name="option<?= (int) $poll['multiple'] ? '[]' : '' ?>" value="<?= (int) $option['id'] ?>"<?= (int) $poll['multiple'] ? '' : ' required' ?>>
                            <span class="option-label"><?= $option['label'] ?></span>
                        </label>
                    <?php endforeach; ?>
                    <div class="vote-actions">
                        <button class="button button-primary" type="submit" name="vote" value="1" data-vote-button>Submit vote</button>
                        <span class="small muted">No account needed.</span>
                    </div>
                </form>
            <?php endif; ?>

            <?php if ($showResults): ?>
                <div class="<?= (!$closed && !$voted && ($poll['status'] ?? 'published') === 'published') ? 'results-block' : '' ?>">
                    <div class="results-head">
                        <div>
                            <h2 <?= (!$closed && !$voted && ($poll['status'] ?? 'published') === 'published') ? '' : 'id="vote-heading"' ?>>Live results</h2>
                            <p class="vote-hint"><?= $closed ? 'Final result.' : 'Updated every time someone votes.' ?></p>
                        </div>
                        <span class="badge <?= $closed ? 'badge-closed' : 'badge-live' ?>"><?= $closed ? 'Final' : 'Live' ?></span>
                    </div>

                    <div class="result-rows">
                        <?php foreach ($options as $option): ?>
                            <?php
                            $count = (int) $option['votes'];
                            $percent = $totalVotes > 0 ? (int) round(($count / $totalVotes) * 100) : 0;
                            $leading = $count > 0 && $count === $maxVotes;
                            ?>
                            <div class="result-row<?= $leading ? ' is-leading' : '' ?>">
                                <div class="result-row-head">
                                    <span><?= $option['label'] ?></span>
                                    <span><?= $count ?> <?= $count === 1 ? 'vote' : 'votes' ?> · <?= $percent ?>%</span>
                                </div>
                                <div class="result-track">
                                    <div class="result-fill" data-width="<?= $percent ?>" style="width: <?= $percent ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="results-total"><?= number_format($totalVotes) ?> total <?= $totalVotes === 1 ? 'selection' : 'selections' ?><?= (int) $poll['multiple'] ? ' (multiple choice)' : '' ?></p>
                </div>
            <?php endif; ?>
        </section>
    </article>

    <aside class="poll-side">
        <section class="side-card">
            <h3>Share this poll</h3>
            <div class="share-buttons">
                <a class="share-btn" href="https://wa.me/?text=<?= urlencode($poll['question'] . ' ' . $shareUrl) ?>" target="_blank" rel="noopener noreferrer">
                    <svg viewBox="0 0 24 24"><path d="M21 11.5a8.5 8.5 0 0 1-12.4 7.6L3 21l1.9-5.5A8.5 8.5 0 1 1 21 11.5Z"/><path d="M8.5 9.5c.4 2.4 2.1 4.1 4.5 4.5"/></svg>
                    WhatsApp
                </a>
                <a class="share-btn" href="https://x.com/intent/tweet?text=<?= urlencode($poll['question']) ?>&amp;url=<?= urlencode($shareUrl) ?>" target="_blank" rel="noopener noreferrer">
                    <svg viewBox="0 0 24 24"><path d="m4 4 16 16M20 4 4 20"/></svg>
                    X
                </a>
                <a class="share-btn" href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($shareUrl) ?>" target="_blank" rel="noopener noreferrer">
                    <svg viewBox="0 0 24 24"><path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8Z"/></svg>
                    Facebook
                </a>
                <button class="share-btn" type="button" data-qr="<?= e($shareUrl) ?>">
                    <svg viewBox="0 0 24 24"><rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><path d="M14 14h2v2h-2zM18 18h2v2h-2zM14 18h2v2h-2zM18 14h2v2h-2z"/></svg>
                    QR code
                </button>
            </div>
            <div class="copy-url">
                <input type="text" id="poll-url" value="<?= e($shareUrl) ?>" readonly aria-label="Poll URL">
                <button class="button button-soft button-small" type="button" data-copy="#poll-url">Copy</button>
            </div>
        </section>

        <section class="side-card">
            <h3>Poll details</h3>
            <div class="side-stats">
                <div class="side-stat"><span>Total votes</span><strong><?= number_format($totalVotes) ?></strong></div>
                <div class="side-stat"><span>Voting mode</span><strong><?= (int) $poll['multiple'] ? 'Multiple choice' : 'Single choice' ?></strong></div>
                <div class="side-stat"><span>Results</span><strong><?= (int) $poll['hide_results'] ? 'Hidden until vote' : 'Always visible' ?></strong></div>
                <div class="side-stat"><span>Closes</span><strong><?= $poll['close_at'] ? e(format_date((string) $poll['close_at'])) : 'No deadline' ?></strong></div>
                <div class="side-stat"><span>Category</span><strong><?= e($poll['category']) ?></strong></div>
            </div>
        </section>

        <?php if ($canManage): ?>
            <section class="side-card">
                <h3>Manage poll</h3>
                <div class="manage-links">
                    <a href="edit.php?id=<?= $id ?>">✎ Edit poll</a>
                    <?php if (!$closed): ?>
                        <a href="close.php?id=<?= $id ?>" data-confirm="Close this poll? Voting will stop.">◼ Close voting</a>
                    <?php endif; ?>
                    <a href="export.php?id=<?= $id ?>">↓ Export results (CSV)</a>
                    <a class="danger-link" href="delete.php?id=<?= $id ?>" data-confirm="Delete this poll and all its votes? This cannot be undone.">× Delete poll</a>
                </div>
            </section>
        <?php endif; ?>

        <section class="side-card">
            <h3>Something wrong?</h3>
            <p class="small muted" style="margin-bottom: 11px;">Flag a biased question or an option that breaks the rules.</p>
            <?php if (current_user()): ?>
                <a class="button button-ghost button-small button-block" href="report.php?id=<?= $id ?>">Report this poll</a>
            <?php else: ?>
                <a class="button button-ghost button-small button-block" href="login.php">Log in to report</a>
            <?php endif; ?>
        </section>
    </aside>
</div>

<dialog id="qr-dialog">
    <div class="dialog-body">
        <h3>Scan to vote</h3>
        <p>Point a phone camera at the code.</p>
        <img data-qr-image alt="QR code for this poll">
        <p class="small muted" data-qr-url style="overflow-wrap: anywhere;"></p>
        <button class="button button-ghost button-small" type="button" data-dialog-close>Close</button>
    </div>
</dialog>

<?php require APP_DIR . '/views/footer.php'; ?>
