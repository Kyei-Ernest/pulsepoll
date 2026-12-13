<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
app_boot();

$pdo = db();
$trending = $pdo->query(
    "SELECT p.*, u.username,
            (SELECT COUNT(*) FROM votes v WHERE v.poll_id = p.id) AS vote_count
     FROM polls p
     JOIN users u ON u.id = p.user_id
     WHERE p.status = 'published'
     ORDER BY vote_count DESC, p.created_at DESC
     LIMIT 6"
)->fetchAll();

$categories = $pdo->query(
    "SELECT category, COUNT(*) AS total
     FROM polls
     WHERE status = 'published'
     GROUP BY category
     ORDER BY total DESC, category ASC"
)->fetchAll();

$totalPolls = (int) $pdo->query("SELECT COUNT(*) FROM polls WHERE status = 'published'")->fetchColumn();
$totalVotes = (int) $pdo->query("SELECT COUNT(*) FROM votes")->fetchColumn();
$totalUsers = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

$featured = $trending[0] ?? null;
if ($featured) {
    $featuredOptions = poll_options_with_counts((int) $featured['id']);
    $featuredTotal = array_sum(array_map(static fn (array $option): int => (int) $option['votes'], $featuredOptions));
    $featuredTotal = max(1, $featuredTotal);
} else {
    $featuredOptions = [];
    $featuredTotal = 1;
}

$pageTitle = 'Home';
$bodyClass = 'home';
require APP_DIR . '/views/header.php';
?>

<section class="hero">
    <div>
        <span class="eyebrow">Campus decisions · counted</span>
        <h1>Put it<br>to a <span class="mark">vote.</span></h1>
        <p class="lede">Make a poll in under a minute, share one link, and get an answer the group chat can't talk over.</p>
        <div class="hero-actions">
            <a class="button button-primary" href="create.php">Create a poll</a>
            <a class="button button-ghost" href="#polls">Browse polls</a>
        </div>
        <div class="hero-meta">
            <span class="live-dot" aria-hidden="true"></span>
            <span><strong><?= number_format($totalPolls) ?></strong> polls open · <strong><?= number_format($totalVotes) ?></strong> votes counted</span>
        </div>
    </div>

    <div class="hero-panel" aria-label="Example live poll">
        <?php if ($featured): ?>
            <div class="live-card">
                <div class="live-head">
                    <span class="live-label"><span class="live-dot"></span> Live result</span>
                    <span class="badge <?= e(category_class((string) $featured['category'])) ?>"><?= e($featured['category']) ?></span>
                </div>
                <h2 class="live-question"><?= $featured['question'] ?></h2>
                <p class="live-sub"><?= number_format((int) $featured['vote_count']) ?> votes · updated just now</p>

                <?php foreach (array_slice($featuredOptions, 0, 4) as $option): ?>
                    <?php $percent = (int) round(((int) $option['votes'] / $featuredTotal) * 100); ?>
                    <div class="live-option">
                        <div class="live-option-head">
                            <span><?= $option['label'] ?></span>
                            <span><?= $percent ?>%</span>
                        </div>
                        <div class="live-meter"><span style="width: <?= max(4, $percent) ?>%"></span></div>
                    </div>
                <?php endforeach; ?>

                <div class="live-footer">
                    <span>One vote per person</span>
                    <a class="link-arrow" href="poll.php?id=<?= (int) $featured['id'] ?>">Open poll</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="stats-row" aria-label="Site statistics">
    <div class="stat-card">
        <span class="stat-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M5 20V10M12 20V4M19 20v-7"/></svg>
        </span>
        <div><strong><?= number_format($totalPolls) ?></strong><span>Open polls</span></div>
    </div>
    <div class="stat-card">
        <span class="stat-icon accent" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M4 19V9M10 19V5M16 19v-7M22 19H2"/></svg>
        </span>
        <div><strong><?= number_format($totalVotes) ?></strong><span>Total votes</span></div>
    </div>
    <div class="stat-card">
        <span class="stat-icon success" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/></svg>
        </span>
        <div><strong><?= number_format($totalUsers) ?></strong><span>Registered voters</span></div>
    </div>
</section>

<?php if ($categories): ?>
    <div class="chip-row" aria-label="Browse categories">
        <?php foreach ($categories as $category): ?>
            <a class="filter-chip" href="search.php?q=&category=<?= urlencode((string) $category['category']) ?>">
                <?= e($category['category']) ?> <span><?= (int) $category['total'] ?></span>
            </a>
        <?php endforeach; ?>
        <a class="filter-chip filter-chip-all" href="search.php?q=">All polls <span>→</span></a>
    </div>
<?php endif; ?>

<section id="polls" style="margin-top: 42px;">
    <div class="section-head">
        <div>
            <p class="section-kicker">On the ballot</p>
            <h2>What's being decided</h2>
        </div>
        <a class="link-arrow" href="search.php?q=">All polls</a>
    </div>

    <?php if ($trending): ?>
        <div class="poll-grid">
            <?php foreach ($trending as $poll): ?>
                <?php require APP_DIR . '/views/poll-card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <span class="empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M5 20V10M12 20V4M19 20v-7"/></svg>
            </span>
            <h2>No polls on the ballot yet</h2>
            <p>Start with a question the group actually needs to settle.</p>
            <a class="button button-primary" href="create.php">Start the first poll</a>
        </div>
    <?php endif; ?>
</section>

<section class="cta-band">
    <div>
        <p class="section-kicker">Your turn</p>
        <h2>Put a question on the ballot.</h2>
        <p>Two options or ten. Anonymous or signed in. Results start with the first vote.</p>
    </div>
    <a class="button button-accent" href="create.php">Start a poll</a>
</section>

<?php require APP_DIR . '/views/footer.php'; ?>
