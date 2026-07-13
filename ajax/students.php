<?php
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../functions.php';
requireLogin();

$action = $_GET['action'] ?? '';
$input  = json_decode(file_get_contents('php://input'), true) ?? [];

if (!verifyCsrf()) jsonResponse(false, 'Invalid security token.');

$pdo = db();

switch ($action) {
    case 'add':
        requireAdmin();
        $name      = trim($input['name'] ?? '');
        $className = trim($input['class_name'] ?? '');
        $fee       = (float) ($input['monthly_fee'] ?? 0);
        $phone     = trim($input['phone'] ?? '');
        $guardian  = trim($input['guardian_phone'] ?? '');
        $address   = trim($input['address'] ?? '');
        $admission = trim($input['admission_date'] ?? '') ?: null;
        $status    = in_array($input['status'] ?? '', ['active', 'inactive']) ? $input['status'] : 'active';

        if (!$name || $fee < 0) jsonResponse(false, 'Student name and a valid monthly fee are required.');

        $pdo->prepare("INSERT INTO students (name, class_name, monthly_fee, phone, guardian_phone, address, admission_date, status) VALUES (?,?,?,?,?,?,?,?)")
            ->execute([$name, $className ?: null, $fee, $phone ?: null, $guardian ?: null, $address ?: null, $admission, $status]);
        jsonResponse(true, 'Student added successfully.');

    case 'edit':
        requireAdmin();
        $id        = (int) ($input['id'] ?? 0);
        $name      = trim($input['name'] ?? '');
        $className = trim($input['class_name'] ?? '');
        $fee       = (float) ($input['monthly_fee'] ?? 0);
        $phone     = trim($input['phone'] ?? '');
        $guardian  = trim($input['guardian_phone'] ?? '');
        $address   = trim($input['address'] ?? '');
        $admission = trim($input['admission_date'] ?? '') ?: null;
        $status    = in_array($input['status'] ?? '', ['active', 'inactive']) ? $input['status'] : 'active';

        if (!$id || !$name || $fee < 0) jsonResponse(false, 'Missing required fields.');

        $pdo->prepare("UPDATE students SET name=?, class_name=?, monthly_fee=?, phone=?, guardian_phone=?, address=?, admission_date=?, status=?, updated_at=NOW() WHERE id=?")
            ->execute([$name, $className ?: null, $fee, $phone ?: null, $guardian ?: null, $address ?: null, $admission, $status, $id]);
        jsonResponse(true, 'Student updated.');

    case 'delete':
        requireAdmin();
        $id = (int) ($input['id'] ?? 0);
        if (!$id) jsonResponse(false, 'Invalid ID.');
        $pdo->prepare("DELETE FROM students WHERE id=?")->execute([$id]);
        jsonResponse(true, 'Student deleted.');

    default:
        jsonResponse(false, 'Unknown action.');
}
