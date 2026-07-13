<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
requireLogin();
$pageTitle = 'Dashboard';
$pdo = db();

$activeStudents = (int) $pdo->query("SELECT COUNT(*) FROM students WHERE status = 'active'")->fetchColumn();
$currentMonth = date('Y-m');

$collectedStmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM fees WHERE month = ? AND paid_date IS NOT NULL");
$collectedStmt->execute([$currentMonth]);
$monthCollected = (float) $collectedStmt->fetchColumn();

$dueStmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0), COUNT(*) FROM fees WHERE month = ? AND paid_date IS NULL");
$dueStmt->execute([$currentMonth]);
[$monthDue, $dueCount] = $dueStmt->fetch(PDO::FETCH_NUM);
$monthDue = (float) $monthDue;

$today = date('Y-m-d');
$attStmt = $pdo->prepare("SELECT status, COUNT(*) AS cnt FROM attendance WHERE date = ? GROUP BY status");
$attStmt->execute([$today]);
$attToday = ['present' => 0, 'absent' => 0, 'late' => 0];
foreach ($attStmt->fetchAll() as $row) { $attToday[$row['status']] = (int) $row['cnt']; }

$recentPayments = $pdo->query("
    SELECT f.*, s.name AS student_name
    FROM fees f JOIN students s ON f.student_id = s.id
    WHERE f.paid_date IS NOT NULL
    ORDER BY f.paid_date DESC, f.id DESC
    LIMIT 6
")->fetchAll();

include __DIR__ . '/includes/layout_header.php';
?>

<!-- ── Stat Cards ── -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="stat-card sc-blue h-100">
            <div class="sc-label">Active Students</div>
            <div class="sc-value"><?= $activeStudents ?></div>
            <div class="sc-sub">Currently enrolled</div>
            <i class="fas fa-user-graduate sc-icon"></i>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card sc-green h-100">
            <div class="sc-label">This Month Collected</div>
            <div class="sc-value"><?= formatMoney($monthCollected) ?></div>
            <div class="sc-sub"><?= formatMonth($currentMonth) ?></div>
            <i class="fas fa-hand-holding-usd sc-icon"></i>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card sc-amber h-100">
            <div class="sc-label">Fees Due</div>
            <div class="sc-value"><?= formatMoney($monthDue) ?></div>
            <div class="sc-sub"><?= (int) $dueCount ?> student(s)</div>
            <i class="fas fa-triangle-exclamation sc-icon"></i>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card sc-purple h-100">
            <div class="sc-label">Today's Attendance</div>
            <div class="sc-value"><?= $attToday['present'] + $attToday['late'] ?>/<?= $activeStudents ?></div>
            <div class="sc-sub"><?= $attToday['absent'] ?> absent</div>
            <i class="fas fa-clipboard-check sc-icon"></i>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">
                <h5>Recent Fee Payments</h5>
                <a href="<?= SITE_URL ?>/fees.php" class="btn btn-sm btn-outline-primary btn-card-action">View All</a>
            </div>
            <?php if ($recentPayments): ?>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Student</th><th>Month</th><th>Amount</th><th>Paid On</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentPayments as $p): ?>
                    <tr>
                        <td class="fw-600 fs-13"><?= sanitize($p['student_name']) ?></td>
                        <td class="text-muted fs-13"><?= formatMonth($p['month']) ?></td>
                        <td class="amount-pos"><?= formatMoney($p['amount']) ?></td>
                        <td class="text-muted fs-13"><?= formatDate($p['paid_date']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state"><div class="es-icon"><i class="fas fa-money-bill-wave"></i></div><p>No payments recorded yet</p></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">
                <h5>Today's Attendance Summary</h5>
                <a href="<?= SITE_URL ?>/attendance.php" class="btn btn-sm btn-outline-primary btn-card-action">Take Attendance</a>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-muted fs-13">Present</span>
                    <span class="badge bg-success-subtle text-success"><?= $attToday['present'] ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-muted fs-13">Late</span>
                    <span class="badge bg-warning-subtle text-warning"><?= $attToday['late'] ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-muted fs-13">Absent</span>
                    <span class="badge bg-danger-subtle text-danger"><?= $attToday['absent'] ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                    <span class="text-muted fs-13">Not marked</span>
                    <span class="badge bg-secondary-subtle text-secondary"><?= max(0, $activeStudents - array_sum($attToday)) ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/layout_footer.php'; ?>
