<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

require_login();
require_role('admin');

$pdo = Database::getConnection();

// Aggregate KPI metrics by month (dummy aggregation for demo)
$rows = $pdo->query('SELECT student_id, metric_key, metric_value, updated_at FROM kpi_metrics ORDER BY updated_at')->fetchAll();

$labels = [];
$series = [
  'course_completion' => [],
  'attendance' => [],
  'feedback_frequency' => [],
  'project_milestones' => [],
  'avg_academic_perf' => [],
];

foreach ($rows as $r) {
    $label = date('M y', strtotime($r['updated_at']));
    if (!in_array($label, $labels, true)) $labels[] = $label;
}

foreach (array_keys($series) as $k) {
    $series[$k] = array_fill(0, count($labels), null);
}

// Simple last-seen per month per key
foreach ($rows as $r) {
    $label = date('M y', strtotime($r['updated_at']));
    $idx = array_search($label, $labels, true);
    if ($idx === false) continue;
    $key = $r['metric_key'];
    if (isset($series[$key])) {
        $series[$key][$idx] = (float)$r['metric_value'];
    }
}

header('Content-Type: application/json');
echo json_encode([
  'labels' => $labels,
  'datasets' => [
    ['label' => 'Course Completion %', 'data' => $series['course_completion'], 'borderColor' => '#0d6efd'],
    ['label' => 'Attendance %', 'data' => $series['attendance'], 'borderColor' => '#198754'],
    ['label' => 'Feedback Frequency', 'data' => $series['feedback_frequency'], 'borderColor' => '#ffc107'],
    ['label' => 'Project Milestones %', 'data' => $series['project_milestones'], 'borderColor' => '#dc3545'],
    ['label' => 'Avg Academic %', 'data' => $series['avg_academic_perf'], 'borderColor' => '#6f42c1'],
  ],
]);
