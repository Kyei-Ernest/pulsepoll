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
    http_response_code(404);
    $pageTitle = 'Poll not found';
    require APP_DIR . '/views/header.php';
    ?>
    <section class="not-found">
        <div class="code">404</div>
        <h1>That poll does not exist.</h1>
        <p>It may have been deleted, or the link may be wrong.</p>
        <a class="button button-primary" href="dashboard.php">Back to dashboard</a>
    </section>
    <?php
    require APP_DIR . '/views/footer.php';
    exit;
}

// VULN (extra): there is no ownership check here. Any signed-in user can edit
// any poll simply by changing the id in the URL.
$categories = ['Campus', 'Food', 'Tech', 'Lifestyle', 'Sports', 'General'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $question = trim((string) ($_POST['question'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $category = (string) ($_POST['category'] ?? 'General');
    $hideResults = isset($_POST['hide_results']);
    $closeAt = trim((string) ($_POST['close_at'] ?? ''));

    if (mb_strlen($question) < 5 || mb_strlen($question) > 200) {
        $error = 'The question must be between 5 and 200 characters.';
    } elseif (!in_array($category, $categories, true)) {
        $error = 'Choose a valid category.';
    } else {
        $closeSql = null;
        if ($closeAt !== '') {
            $timestamp = strtotime($closeAt);
            if ($timestamp === false) {
                $error = 'That closing date is not valid.';
            } else {
                $closeSql = date('Y-m-d H:i:s', $timestamp);
            }
        }

        if ($error === '') {
            $update = db()->prepare(
                'UPDATE polls
                 SET question = ?, description = ?, category = ?, hide_results = ?, close_at = ?
                 WHERE id = ?'
            );
            $update->execute([
                $question,
                $description,
                $category,
                $hideResults ? 1 : 0,
                $closeSql,
                $id,
            ]);
            flash('Poll updated.');
            redirect('poll.php?id=' . $id);
        }

        $poll['question'] = $question;
        $poll['description'] = $description;
        $poll['category'] = $category;
        $poll['hide_results'] = $hideResults ? 1 : 0;
        $poll['close_at'] = $closeAt !== '' ? date('Y-m-d H:i:s', strtotime($closeAt) ?: time()) : null;
    }
}

$options = poll_options_with_counts($id);
$closeValue = '';
if (!empty($poll['close_at'])) {
    $timestamp = strtotime((string) $poll['close_at']);
    if ($timestamp !== false) {
        $closeValue = date('Y-m-d\TH:i', $timestamp);
    }
}

$pageTitle = 'Edit poll';
require APP_DIR . '/views/header.php';
?>

<div class="poll-layout" style="padding-top: 16px;">
    <section class="poll-main">
        <p class="section-kicker">Edit poll #<?= $id ?></p>
        <h1 style="margin: 0 0 5px; font-family: var(--font-display); font-size: clamp(1.9rem, 4vw, 2.6rem); font-weight: 600; letter-spacing: -.045em;">Tune the question.</h1>
        <p class="muted" style="margin: 0 0 22px; font-size: 13px;">Changes appear immediately. Existing votes stay attached to their options.</p>

        <?php if ($error !== ''): ?>
            <div class="form-error" role="alert" style="margin-bottom: 15px;"><?= e($error) ?></div>
        <?php endif; ?>

        <form class="form" method="post" action="edit.php?id=<?= $id ?>">
            <div class="field">
                <label for="question">Poll question</label>
                <input class="input" type="text" id="question" name="question" maxlength="200" value="<?= e($poll['question']) ?>" required>
            </div>
            <div class="field">
                <label for="description">Description</label>
                <textarea id="description" name="description" maxlength="600"><?= e($poll['description']) ?></textarea>
            </div>
            <div class="form-row">
                <div class="field">
                    <label for="category">Category</label>
                    <select id="category" name="category">
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= e($category) ?>"<?= $poll['category'] === $category ? ' selected' : '' ?>><?= e($category) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="close_at">Closing date</label>
                    <input class="input" type="datetime-local" id="close_at" name="close_at" value="<?= e($closeValue) ?>">
                </div>
            </div>

            <div class="field">
                <label>Options</label>
                <div class="option-editor">
                    <?php foreach ($options as $index => $option): ?>
                        <div class="option-editor-row">
                            <span class="option-index" aria-hidden="true"><?= $index + 1 ?></span>
                            <input class="input" type="text" value="<?= e($option['label']) ?>" readonly aria-label="Option <?= $index + 1 ?>">
                        </div>
                    <?php endforeach; ?>
                </div>
                <span class="help">Option labels are locked after publishing because votes are already attached.</span>
            </div>

            <label class="check-row">
                <input type="checkbox" name="hide_results" value="1"<?= (int) $poll['hide_results'] ? ' checked' : '' ?>>
                <span>Hide results until after voting<small>Voters see the result only after they submit.</small></span>
            </label>

            <div class="form-actions">
                <button class="button button-primary" type="submit">Save changes</button>
                <a class="button button-ghost" href="poll.php?id=<?= $id ?>">Cancel</a>
            </div>
        </form>
    </section>

    <aside class="poll-side">
        <section class="side-card">
            <h3>Poll status</h3>
            <div class="side-stats">
                <div class="side-stat"><span>Status</span><strong><?= e(ucfirst((string) $poll['status'])) ?></strong></div>
                <div class="side-stat"><span>Votes</span><strong><?= number_format(poll_total_votes($id)) ?></strong></div>
                <div class="side-stat"><span>Owner</span><strong>#<?= (int) $poll['user_id'] ?></strong></div>
            </div>
        </section>
        <a class="button button-ghost button-block" href="dashboard.php">Back to dashboard</a>
    </aside>
</div>

<?php require APP_DIR . '/views/footer.php'; ?>
