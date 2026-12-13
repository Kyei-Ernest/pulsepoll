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
    redirect('dashboard.php');
}

// VULN (extra): no ownership check and no CSRF token. A GET request changes
// state, so an image tag or link can close someone else's poll.
if ($poll['status'] === 'closed') {
    flash('That poll is already closed.', 'info');
    redirect('poll.php?id=' . $id);
}

$update = db()->prepare("UPDATE polls SET status = 'closed' WHERE id = ?");
$update->execute([$id]);

flash('Voting closed for “' . $poll['question'] . '”.');
redirect('poll.php?id=' . $id);
