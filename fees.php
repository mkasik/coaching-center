<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
requireLogin();
$pageTitle = 'Fees';
$pdo = db();

$month = $_GET['month'] ?? date('Y-m');

$stmt = $pdo->prepare("
    SELECT f.*, s.name AS student_name, s.class_name
    FROM fees f
    JOIN students s ON f.student_id = s.id
    WHERE f.month = ?
    ORDER BY (f.paid_date IS NULL) DESC, s.name
");
$stmt->execute([$month]);
$fees = $stmt->fetchAll();

$totalDue  = array_sum(array_map(fn($f) => $f['paid_date'] ? 0 : (float) $f['amount'], $fees));
$totalPaid = array_sum(array_map(fn($f) => $f['paid_date'] ? (float) $f['amount'] : 0, $fees));

include __DIR__ . '/includes/layout_header.php';
?>

<div class="page-actions">
    <div>
        <h2>Fees — <?= formatMonth($month) ?></h2>
        <div class="sub">Collected: <strong class="text-success"><?= formatMoney($totalPaid) ?></strong> · Due: <strong class="text-danger"><?= formatMoney($totalDue) ?></strong></div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <form method="get" class="d-flex gap-2">
            <input type="month" name="month" value="<?= sanitize($month) ?>" class="form-control form-control-sm" onchange="this.form.submit()">
        </form>
        <?php if (isAdmin()): ?>
        <button class="btn btn-primary btn-sm" onclick="generateFees()">
            <i class="fas fa-bolt me-1"></i> Generate This Month's Fees
        </button>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <?php if ($fees): ?>
    <div class="table-responsive">
        <table class="table">
            <thead><tr>
                <th>#</th><th>Student</th><th>Class</th><th>Amount</th><th>Status</th><th>Paid Date</th>
                <?php if (isAdmin()): ?><th>Actions</th><?php endif; ?>
            </tr></thead>
            <tbody>
            <?php foreach ($fees as $idx => $f): ?>
            <tr>
                <td class="text-muted"><?= $idx + 1 ?></td>
                <td class="fw-600"><?= sanitize($f['student_name']) ?></td>
                <td class="text-muted fs-13"><?= sanitize($f['class_name'] ?? '') ?></td>
                <td class="amount-neutral"><?= formatMoney($f['amount']) ?></td>
                <td><span class="badge <?= feeBadgeClass($f['paid_date']) ?>"><?= $f['paid_date'] ? 'Paid' : 'Due' ?></span></td>
                <td class="text-muted fs-13"><?= formatDate($f['paid_date']) ?></td>
                <?php if (isAdmin()): ?>
                <td>
                    <?php if (!$f['paid_date']): ?>
                    <button class="btn btn-sm btn-outline-success" onclick="markPaid(<?= $f['id'] ?>)"><i class="fas fa-check me-1"></i>Mark Paid</button>
                    <?php else: ?>
                    <button class="btn-act btn-delete" onclick="deleteFee(<?= $f['id'] ?>)" title="Delete"><i class="fas fa-trash"></i></button>
                    <?php endif; ?>
                </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <div class="es-icon"><i class="fas fa-money-bill-wave"></i></div>
        <p>No fee records for this month yet<?= isAdmin() ? ' — click "Generate This Month\'s Fees" to create them' : '' ?></p>
    </div>
    <?php endif; ?>
</div>

<?php
$monthJson = json_encode($month);
$extraJs = <<<JS
<script>
const FEE_MONTH = $monthJson;

async function generateFees() {
    if (!confirmAction('Generate fee records for all active students for ' + FEE_MONTH + '? Existing records will be skipped.')) return;
    const res = await apiPost('/ajax/fees.php?action=generate', { month: FEE_MONTH });
    if (res.success) { showToast(res.message, 'success'); setTimeout(reloadPage, 500); }
    else showToast(res.message, 'danger');
}

async function markPaid(id) {
    const res = await apiPost('/ajax/fees.php?action=mark_paid', { id });
    if (res.success) { showToast(res.message, 'success'); setTimeout(reloadPage, 500); }
    else showToast(res.message, 'danger');
}

async function deleteFee(id) {
    if (!confirmAction('Delete this fee record?')) return;
    const res = await apiPost('/ajax/fees.php?action=delete', { id });
    if (res.success) { showToast(res.message, 'success'); setTimeout(reloadPage, 500); }
    else showToast(res.message, 'danger');
}
</script>
JS;
include __DIR__ . '/includes/layout_footer.php';
