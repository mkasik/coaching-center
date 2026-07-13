<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
requireLogin();
$pageTitle = 'Attendance';
$pdo = db();

$date = $_GET['date'] ?? date('Y-m-d');

$students = $pdo->query("SELECT id, name, class_name FROM students WHERE status = 'active' ORDER BY name")->fetchAll();

$stmt = $pdo->prepare("SELECT student_id, status FROM attendance WHERE date = ?");
$stmt->execute([$date]);
$existing = [];
foreach ($stmt->fetchAll() as $row) {
    $existing[$row['student_id']] = $row['status'];
}

include __DIR__ . '/includes/layout_header.php';
?>

<div class="page-actions">
    <div><h2>Attendance</h2><div class="sub">Mark attendance for a specific date</div></div>
    <form method="get" class="d-flex gap-2 align-items-center">
        <input type="date" name="date" value="<?= sanitize($date) ?>" class="form-control form-control-sm" onchange="this.form.submit()">
    </form>
</div>

<div class="card">
    <?php if ($students): ?>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>#</th><th>Name</th><th>Class</th><th style="width:320px">Attendance</th></tr></thead>
            <tbody>
            <?php foreach ($students as $idx => $s):
                $current = $existing[$s['id']] ?? 'present';
            ?>
            <tr>
                <td class="text-muted"><?= $idx + 1 ?></td>
                <td class="fw-600"><?= sanitize($s['name']) ?></td>
                <td class="text-muted fs-13"><?= sanitize($s['class_name'] ?? '') ?></td>
                <td>
                    <div class="btn-group btn-group-sm att-group" data-student-id="<?= $s['id'] ?>" role="group">
                        <button type="button" class="btn btn-outline-success <?= $current === 'present' ? 'active' : '' ?>" data-status="present">Present</button>
                        <button type="button" class="btn btn-outline-warning <?= $current === 'late' ? 'active' : '' ?>" data-status="late">Late</button>
                        <button type="button" class="btn btn-outline-danger <?= $current === 'absent' ? 'active' : '' ?>" data-status="absent">Absent</button>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="p-3 border-top d-flex justify-content-between align-items-center">
        <div id="attSummary" class="text-muted fs-13"></div>
        <button class="btn btn-primary btn-sm" id="attSaveBtn" onclick="saveAttendance()">
            <i class="fas fa-save me-1"></i> Save Attendance
        </button>
    </div>
    <?php else: ?>
    <div class="empty-state"><div class="es-icon"><i class="fas fa-user-graduate"></i></div><p>No active students to mark attendance for</p></div>
    <?php endif; ?>
</div>

<?php
$dateJson = json_encode($date);
$extraJs = <<<JS
<script>
const ATT_DATE = $dateJson;

document.querySelectorAll('.att-group').forEach(group => {
    group.querySelectorAll('button').forEach(btn => {
        btn.addEventListener('click', () => {
            group.querySelectorAll('button').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        });
    });
});

async function saveAttendance() {
    const records = [];
    document.querySelectorAll('.att-group').forEach(group => {
        const activeBtn = group.querySelector('button.active');
        records.push({
            student_id: parseInt(group.dataset.studentId),
            status: activeBtn ? activeBtn.dataset.status : 'present'
        });
    });

    const btn = document.getElementById('attSaveBtn');
    btn.disabled = true;
    const res = await apiPost('/ajax/attendance.php?action=save', { date: ATT_DATE, records });
    btn.disabled = false;

    if (res.success) showToast(res.message, 'success');
    else showToast(res.message, 'danger');
}
</script>
JS;
include __DIR__ . '/includes/layout_footer.php';
