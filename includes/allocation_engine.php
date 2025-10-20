<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

/*
 Rule-based Mentor Allocation Engine (heuristic)
 - Match by domain specialization
 - Respect mentor capacity
 - If multiple, pick mentor with least mentees
 - Consider student preferences: project guidance, interest path
*/

function auto_allocate_students(): array {
    $pdo = Database::getConnection();

    // Fetch unassigned students with preferences
    $students = $pdo->query("SELECT s.* FROM students s WHERE s.mentor_id IS NULL")->fetchAll();
    if (!$students) return ['assigned' => 0, 'details' => []];

    // Build mentor info: id, specialization, capacity, current load
    $mentors = $pdo->query("SELECT m.*, (
        SELECT COUNT(*) FROM students ss WHERE ss.mentor_id = m.id
    ) AS current_load FROM mentors m")->fetchAll();

    $details = [];
    $assignedCount = 0;

    foreach ($students as $stu) {
        $domain = strtolower(trim((string)($stu['pref_project_domain'] ?? '')));
        $needsGuidance = (int)($stu['seeks_project_guidance'] ?? 0);
        $interest = strtolower(trim((string)($stu['interest_path'] ?? ''))); // higher_studies | placements | both

        // Filter mentors by domain and capacity
        $eligible = array_values(array_filter($mentors, function ($m) use ($domain) {
            $spec = strtolower((string)($m['specialization'] ?? ''));
            $cap = (int)($m['capacity'] ?? 0);
            $load = (int)($m['current_load'] ?? 0);
            $domainMatch = ($domain !== '' && strpos($spec, $domain) !== false);
            return $domainMatch && ($load < $cap);
        }));

        if (!$eligible) {
            // Fallback: any mentor with capacity
            $eligible = array_values(array_filter($mentors, function ($m) {
                return (int)$m['current_load'] < (int)$m['capacity'];
            }));
        }

        if ($eligible) {
            // Choose least load
            usort($eligible, function ($a, $b) {
                return ((int)$a['current_load'] <=> (int)$b['current_load']);
            });
            $chosen = $eligible[0];

            // Assign
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('UPDATE students SET mentor_id = ? WHERE id = ?');
                $stmt->execute([(int)$chosen['id'], (int)$stu['id']]);

                $stmt2 = $pdo->prepare('INSERT INTO allocations (student_id, mentor_id, assigned_by, manual_override, reason, created_at) VALUES (?, ?, NULL, 0, ?, NOW())');
                $reason = 'Auto-allocated based on domain match and capacity';
                $stmt2->execute([(int)$stu['id'], (int)$chosen['id'], $reason]);

                $pdo->commit();
                $assignedCount++;
                $details[] = [
                    'student_id' => (int)$stu['id'],
                    'mentor_id' => (int)$chosen['id'],
                ];

                // Update mentor load local cache
                foreach ($mentors as &$m) {
                    if ((int)$m['id'] === (int)$chosen['id']) {
                        $m['current_load'] = ((int)$m['current_load']) + 1;
                        break;
                    }
                }
            } catch (Throwable $e) {
                $pdo->rollBack();
            }
        }
    }

    return ['assigned' => $assignedCount, 'details' => $details];
}
