<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../functions.php';
requireLogin();

$action = $_GET['action'] ?? '';
$input  = json_decode(file_get_contents('php://input'), true) ?? [];

if (!verifyCsrf()) jsonResponse(false, 'Invalid security token.');

$pdo = db();

switch ($action) {
    case 'generate':
        requireAdmin();
        $month = trim($input['month'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) jsonResponse(false, 'Invalid month.');

        $students = $pdo->query("SELECT id, monthly_fee FROM students WHERE status = 'active'")->fetchAll();
        $insert = $pdo->prepare("INSERT IGNORE INTO fees (student_id, month, amount) VALUES (?, ?, ?)");

        $created = 0;
        foreach ($students as $s) {
            $insert->execute([$s['id'], $month, $s['monthly_fee']]);
            if ($insert->rowCount() > 0) $created++;
        }

        jsonResponse(true, "Generated $created new fee record(s) for $month.");

    case 'mark_paid':
        requireAdmin();
        $id = (int) ($input['id'] ?? 0);
        if (!$id) jsonResponse(false, 'Invalid ID.');
        $pdo->prepare("UPDATE fees SET paid_date = CURDATE() WHERE id = ?")->execute([$id]);
        jsonResponse(true, 'Marked as paid.');

    case 'delete':
        requireAdmin();
        $id = (int) ($input['id'] ?? 0);
        if (!$id) jsonResponse(false, 'Invalid ID.');
        $pdo->prepare("DELETE FROM fees WHERE id = ?")->execute([$id]);
        jsonResponse(true, 'Fee record deleted.');

    default:
        jsonResponse(false, 'Unknown action.');
}
