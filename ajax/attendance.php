<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../functions.php';
requireLogin();

$action = $_GET['action'] ?? '';
$input  = json_decode(file_get_contents('php://input'), true) ?? [];

if (!verifyCsrf()) jsonResponse(false, 'Invalid security token.');

$pdo = db();

switch ($action) {
    case 'save':
        $date    = trim($input['date'] ?? '');
        $records = $input['records'] ?? [];

        if (!$date || !is_array($records)) jsonResponse(false, 'Missing date or records.');

        $stmt = $pdo->prepare("
            INSERT INTO attendance (student_id, date, status) VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE status = VALUES(status), updated_at = NOW()
        ");

        $count = 0;
        foreach ($records as $r) {
            $studentId = (int) ($r['student_id'] ?? 0);
            $status    = in_array($r['status'] ?? '', ['present', 'absent', 'late']) ? $r['status'] : 'present';
            if (!$studentId) continue;
            $stmt->execute([$studentId, $date, $status]);
            $count++;
        }

        jsonResponse(true, "Attendance saved for $count student(s).");

    default:
        jsonResponse(false, 'Unknown action.');
}
