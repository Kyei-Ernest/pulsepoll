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

// VULN (extra): no ownership check and no CSRF token. A signed-in user can
// delete any poll by changing the id in this GET request.
db()->beginTransaction();
try {
    db()->prepare('DELETE FROM votes WHERE poll_id = ?')->execute([$id]);
    db()->prepare('DELETE FROM reports WHERE poll_id = ?')->execute([$id]);
    db()->prepare('DELETE FROM options WHERE poll_id = ?')->execute([$id]);
    db()->prepare('DELETE FROM polls WHERE id = ?')->execute([$id]);
    db()->commit();
} catch (Throwable $exception) {
    db()->rollBack();
    flash('The poll could not be deleted.', 'error');
    redirect('poll.php?id=' . $id);
}

flash('Poll deleted.');
redirect('dashboard.php');
