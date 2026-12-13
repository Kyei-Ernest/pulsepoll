<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
app_boot();

$q = (string) ($_GET['q'] ?? '');
$category = trim((string) ($_GET['category'] ?? ''));
$sqlError = '';
$sql = '';

try {
    // VULN 2: the search term is concatenated directly into the SQL query.
    $sql = "SELECT p.*, u.username,
                   (SELECT COUNT(*) FROM votes v WHERE v.poll_id = p.id) AS vote_count
            FROM polls p
            JOIN users u ON u.id = p.user_id
            WHERE (p.question LIKE '%$q%' OR p.description LIKE '%$q%')";

    if ($category !== '') {
        $sql .= ' AND p.category = ' . db()->quote($category);
    }

    $sql .= " AND p.status = 'published' ORDER BY p.created_at DESC";

    $results = db()->query($sql)->fetchAll();
} catch (PDOException $exception) {
    $results = [];
    $sqlError = $exception->getMessage();
}

$categories = db()->query(
    "SELECT category, COUNT(*) AS total FROM polls WHERE status = 'published' GROUP BY category ORDER BY category"
)->fetchAll();

$heading = $q !== '' ? 'Search results' : 'All polls';
if ($category !== '') {
    $heading = $category . ' polls';
}
$pageTitle = 'Polls';
require APP_DIR . '/views/header.php';
?>

<section class="search-hero">
    <p class="section-kicker">Browse</p>
    <h1><?= $q !== '' ? 'Search polls.' : 'All the open questions.' ?></h1>
    <p>Filter by category, or search by question, description, or author.</p>

    <form class="search-bar-large" method="get" action="search.php" data-search-form>
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search polls by question or description" aria-label="Search polls" autofocus>
        <?php if ($category !== ''): ?>
            <input type="hidden" name="category" value="<?= e($category) ?>">
        <?php endif; ?>
        <button class="button button-primary" type="submit" data-search-button>Search</button>
    </form>
</section>

<div class="chip-row" aria-label="Filter by category">
    <a class="filter-chip<?= $category === '' ? ' filter-chip-all' : '' ?>" href="search.php?q=<?= urlencode($q) ?>">All <span><?= array_sum(array_map(static fn (array $row): int => (int) $row['total'], $categories)) ?></span></a>
    <?php foreach ($categories as $row): ?>
        <a class="filter-chip<?= $category === $row['category'] ? ' filter-chip-all' : '' ?>" href="search.php?q=<?= urlencode($q) ?>&amp;category=<?= urlencode((string) $row['category']) ?>">
            <?= e($row['category']) ?> <span><?= (int) $row['total'] ?></span>
        </a>
    <?php endforeach; ?>
</div>

<?php if ($sqlError !== ''): ?>
    <div class="sql-error" role="alert">
        <strong>SQL error:</strong> <?= e($sqlError) ?><br>
        <span style="opacity: .75;">Query: <?= e($sql) ?></span>
    </div>
<?php endif; ?>

<div class="result-meta">
    <span><strong><?= count($results) ?></strong> <?= count($results) === 1 ? 'poll' : 'polls' ?><?= $q !== '' ? ' matching “' . e($q) . '”' : '' ?></span>
    <?php if ($category !== ''): ?>
        <a class="link-arrow" href="search.php?q=<?= urlencode($q) ?>">Clear category</a>
    <?php else: ?>
        <span>Sorted by newest</span>
    <?php endif; ?>
</div>

<?php if ($results): ?>
    <div class="result-list">
        <?php foreach ($results as $poll): ?>
            <?php $isDraft = ($poll['status'] ?? 'published') !== 'published'; ?>
            <article class="result-card<?= $isDraft ? ' is-draft' : '' ?>">
                <div class="result-main">
                    <div class="card-top">
                        <span class="badge <?= e(category_class((string) ($poll['category'] ?? 'General'))) ?>"><?= e($poll['category'] ?? 'General') ?></span>
                        <?php if ($isDraft): ?><span class="badge badge-draft">Draft</span><?php endif; ?>
                        <?php if (is_poll_closed($poll)): ?><span class="badge badge-closed">Closed</span><?php endif; ?>
                    </div>
                    <h3><a href="poll.php?id=<?= (int) $poll['id'] ?>"><?= $poll['question'] ?></a></h3>
                    <p><?= $poll['description'] ?></p>
                </div>
                <div class="result-side">
                    <span class="result-votes"><?= number_format((int) ($poll['vote_count'] ?? 0)) ?> votes</span>
                    <a class="button button-soft button-small" href="poll.php?id=<?= (int) $poll['id'] ?>">View poll</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="empty-state">
        <span class="empty-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg>
        </span>
        <h2><?= $sqlError !== '' ? 'That query did not run' : 'No polls found' ?></h2>
        <p><?= $sqlError !== '' ? 'The database rejected the search. Try a different term or inspect the error above.' : 'Try a broader term, or start a new poll.' ?></p>
        <a class="button button-primary" href="create.php">Create a poll</a>
    </div>
<?php endif; ?>

<?php require APP_DIR . '/views/footer.php'; ?>
