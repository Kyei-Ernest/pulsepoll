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

if ((int) current_user()['id'] !== (int) $poll['user_id'] && !is_admin()) {
    http_response_code(403);
    exit('You can only export your own polls.');
}

$options = poll_options_with_counts($id);
$total = array_sum(array_map(static fn (array $option): int => (int) $option['votes'], $options));

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="pulsepoll-' . $id . '.csv"');
header('X-Content-Type-Options: nosniff');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, ['Poll', $poll['question']]);
fputcsv($out, ['Category', $poll['category']]);
fputcsv($out, ['Total selections', $total]);
fputcsv($out, []);
fputcsv($out, ['Option', 'Votes', 'Percentage']);

$csvSafe = static function (string $value): string {
    // Keep exported labels from being interpreted as spreadsheet formulas.
    if (preg_match('/^[=+\-@\t\r]/', $value)) {
        return "'" . $value;
    }
    return $value;
};

foreach ($options as $option) {
    $count = (int) $option['votes'];
    $percent = $total > 0 ? round(($count / $total) * 100, 1) : 0;
    fputcsv($out, [$csvSafe((string) $option['label']), $count, $percent . '%']);
}

fclose($out);
exit;
