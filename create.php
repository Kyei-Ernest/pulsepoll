<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
app_boot();
require_login();

$categories = ['Campus', 'Food', 'Tech', 'Lifestyle', 'Sports', 'General'];
$error = '';
$question = '';
$description = '';
$category = 'Campus';
$options = ['', '', '', ''];
$multiple = false;
$hideResults = false;
$closeAt = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $question = trim((string) ($_POST['question'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $category = (string) ($_POST['category'] ?? 'General');
    $options = array_values((array) ($_POST['options'] ?? []));
    $multiple = isset($_POST['multiple']);
    $hideResults = isset($_POST['hide_results']);
    $closeAt = trim((string) ($_POST['close_at'] ?? ''));

    $cleanOptions = [];
    foreach ($options as $option) {
        $option = trim((string) $option);
        if ($option !== '') {
            $cleanOptions[] = $option;
        }
    }
    $options = $cleanOptions;

    if (mb_strlen($question) < 5) {
        $error = 'Give the poll a question of at least 5 characters.';
    } elseif (mb_strlen($question) > 200) {
        $error = 'Keep the question under 200 characters.';
    } elseif (!in_array($category, $categories, true)) {
        $error = 'Choose a valid category.';
    } elseif (count($options) < 2) {
        $error = 'Add at least two non-empty options.';
    } elseif (count($options) > 10) {
        $error = 'A poll can have at most 10 options.';
    } elseif (array_filter($options, static fn (string $option): bool => mb_strlen($option) > 120)) {
        $error = 'Keep each option under 120 characters.';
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
            $insertPoll = db()->prepare(
                'INSERT INTO polls (user_id, question, description, category, multiple, hide_results, status, close_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $insertPoll->execute([
                current_user()['id'],
                $question,
                $description,
                $category,
                $multiple ? 1 : 0,
                $hideResults ? 1 : 0,
                'published',
                $closeSql,
            ]);
            $pollId = (int) db()->lastInsertId();

            $insertOption = db()->prepare(
                'INSERT INTO options (poll_id, label, position) VALUES (?, ?, ?)'
            );
            foreach ($options as $position => $option) {
                $insertOption->execute([$pollId, $option, $position]);
            }

            flash('Your poll is published. Copy the link and send it out.');
            redirect('poll.php?id=' . $pollId);
        }
    }

    if ($options === []) {
        $options = ['', ''];
    }
}

$pageTitle = 'Create a poll';
$bodyClass = 'create';
require APP_DIR . '/views/header.php';
?>

<div class="poll-layout" style="padding-top: 16px;">
    <section class="poll-main">
        <div class="section-head" style="align-items: flex-start; margin-bottom: 24px;">
            <div>
                <p class="section-kicker">New poll</p>
                <h1 style="margin: 0 0 5px; font-family: var(--font-display); font-size: clamp(2rem, 4vw, 2.8rem); font-weight: 800; letter-spacing: -.055em; text-transform: uppercase;">Put a question on the ballot.</h1>
                <p class="muted" style="margin: 0; font-size: 13.5px;">Keep it clear. Use options people can actually choose between.</p>
            </div>
        </div>

        <?php if ($error !== ''): ?>
            <div class="form-error" role="alert" style="margin-bottom: 16px;"><?= e($error) ?></div>
        <?php endif; ?>

        <form class="form" method="post" action="create.php">
            <div class="field">
                <label for="question">Poll question</label>
                <input class="input" type="text" id="question" name="question" maxlength="200" value="<?= e($question) ?>" placeholder="e.g. Which study spot actually works during finals?" required autofocus>
                <span class="help">One sentence. No need to explain it twice.</span>
            </div>

            <div class="field">
                <label for="description">Description <span class="muted" style="font-weight: 500;">(optional)</span></label>
                <textarea id="description" name="description" maxlength="600" placeholder="Add context, a deadline, or what you will do with the result."><?= e($description) ?></textarea>
            </div>

            <div class="form-row">
                <div class="field">
                    <label for="category">Category</label>
                    <select id="category" name="category">
                        <?php foreach ($categories as $option): ?>
                            <option value="<?= e($option) ?>"<?= $category === $option ? ' selected' : '' ?>><?= e($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="close_at">Closing date <span class="muted" style="font-weight: 500;">(optional)</span></label>
                    <input class="input" type="datetime-local" id="close_at" name="close_at" value="<?= e($closeAt) ?>">
                </div>
            </div>

            <div class="field">
                <label>Options</label>
                <span class="help" style="margin-top: -3px;">Add 2–10 choices. Keep them short and distinct.</span>
                <div class="option-editor" data-option-editor>
                    <?php foreach ($options as $index => $option): ?>
                        <div class="option-editor-row">
                            <span class="option-index" aria-hidden="true"><?= $index + 1 ?></span>
                            <input class="input" type="text" name="options[]" maxlength="120" value="<?= e($option) ?>" placeholder="Option <?= $index + 1 ?>">
                            <button class="remove-option" type="button" aria-label="Remove option"<?= count($options) <= 2 ? ' hidden' : '' ?>>×</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button class="button button-ghost button-small" type="button" data-add-option style="align-self: flex-start; margin-top: 3px;">+ Add option</button>
            </div>

            <div style="padding: 14px 0 4px; border-top: 1px solid var(--line);">
                <label class="check-row">
                    <input type="checkbox" name="multiple" value="1"<?= $multiple ? ' checked' : '' ?>>
                    <span>Allow multiple choices<small>Voters can select more than one option.</small></span>
                </label>
                <label class="check-row">
                    <input type="checkbox" name="hide_results" value="1"<?= $hideResults ? ' checked' : '' ?>>
                    <span>Hide results until after voting<small>Voters see the result only after they submit.</small></span>
                </label>
            </div>

            <div class="form-actions">
                <button class="button button-primary" type="submit">Publish poll</button>
                <a class="button button-ghost" href="dashboard.php">Cancel</a>
            </div>
        </form>
    </section>

    <aside class="poll-side">
        <section class="side-card">
            <h3>Writing a poll</h3>
            <div class="auth-points" style="margin: 0; gap: 11px;">
                <div class="auth-point"><span>1</span> Ask one clear question.</div>
                <div class="auth-point"><span>2</span> Use options people recognise.</div>
                <div class="auth-point"><span>3</span> Send the link where people already are.</div>
            </div>
        </section>
        <section class="side-card">
            <h3>Results from the first vote</h3>
            <p class="small muted" style="margin: 0; line-height: 1.65;">Results update immediately. You can close the poll or export a CSV from the poll page.</p>
        </section>
    </aside>
</div>

<?php require APP_DIR . '/views/footer.php'; ?>
