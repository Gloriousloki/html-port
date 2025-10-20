<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

require_login();
require_role('admin');

$pdo = Database::getConnection();
$rows = $pdo->query('SELECT s.roll_no, s.name, k.metric_key, k.metric_value, k.updated_at FROM kpi_metrics k JOIN students s ON s.id=k.student_id ORDER BY s.roll_no, k.metric_key')->fetchAll();

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="kpi_export.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, ['Roll No', 'Name', 'Metric', 'Value', 'Updated At']);
foreach ($rows as $r) {
    fputcsv($out, [$r['roll_no'], $r['name'], $r['metric_key'], $r['metric_value'], $r['updated_at']]);
}
fclose($out);
