<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
requireLogin();
$pageTitle = 'Reports';
$pdo = db();

// ── Fee collection — last 6 months ──
$feeMonths = [];
for ($i = 5; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("-$i months"));
    $collected = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM fees WHERE month = ? AND paid_date IS NOT NULL");
    $collected->execute([$ym]);
    $due = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM fees WHERE month = ? AND paid_date IS NULL");
    $due->execute([$ym]);
    $feeMonths[$ym] = [
        'label'     => formatMonth($ym),
        'collected' => (float) $collected->fetchColumn(),
        'due'       => (float) $due->fetchColumn(),
    ];
}

// ── Attendance rate per student — current month ──
$currentMonth = date('Y-m');
$attendanceReport = $pdo->prepare("
    SELECT s.id, s.name, s.class_name,
           SUM(CASE WHEN a.status IN ('present','late') THEN 1 ELSE 0 END) AS present_days,
           COUNT(a.id) AS marked_days
    FROM students s
    LEFT JOIN attendance a ON a.student_id = s.id AND DATE_FORMAT(a.date, '%Y-%m') = ?
    WHERE s.status = 'active'
    GROUP BY s.id
    ORDER BY s.name
");
$attendanceReport->execute([$currentMonth]);
$attendanceRows = $attendanceReport->fetchAll();

include __DIR__ . '/includes/layout_header.php';
?>

<div class="page-actions">
    <div><h2>Reports</h2><div class="sub">Fee collection trend and attendance rate</div></div>
</div>

<div class="card mb-4">
    <div class="card-header"><h5>Fee Collection — Last 6 Months</h5></div>
    <div class="card-body">
        <canvas id="feeChart" height="90"></canvas>
    </div>
</div>

<div class="card">
    <div class="card-header"><h5>Attendance Rate — <?= formatMonth($currentMonth) ?></h5></div>
    <?php if ($attendanceRows): ?>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>#</th><th>Student</th><th>Class</th><th>Present Days</th><th>Marked Days</th><th>Rate</th></tr></thead>
            <tbody>
            <?php foreach ($attendanceRows as $idx => $r):
                $rate = $r['marked_days'] > 0 ? round($r['present_days'] / $r['marked_days'] * 100, 1) : null;
            ?>
            <tr>
                <td class="text-muted"><?= $idx + 1 ?></td>
                <td class="fw-600"><?= sanitize($r['name']) ?></td>
                <td class="text-muted fs-13"><?= sanitize($r['class_name'] ?? '') ?></td>
                <td class="text-muted fs-13"><?= (int) $r['present_days'] ?></td>
                <td class="text-muted fs-13"><?= (int) $r['marked_days'] ?></td>
                <td>
                    <?php if ($rate === null): ?>
                    <span class="text-muted">—</span>
                    <?php else: ?>
                    <span class="badge <?= $rate >= 75 ? 'bg-success-subtle text-success' : ($rate >= 50 ? 'bg-warning-subtle text-warning' : 'bg-danger-subtle text-danger') ?>"><?= $rate ?>%</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state"><div class="es-icon"><i class="fas fa-clipboard-check"></i></div><p>No active students</p></div>
    <?php endif; ?>
</div>

<?php
$labels    = json_encode(array_column($feeMonths, 'label'));
$collected = json_encode(array_column($feeMonths, 'collected'));
$due       = json_encode(array_column($feeMonths, 'due'));

$extraJs = <<<JS
<script>
(function(){
    const ctx = document.getElementById('feeChart');
    if (!ctx) return;
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: $labels,
            datasets: [
                { label: 'Collected', data: $collected, backgroundColor: '#10b981', borderRadius: 4 },
                { label: 'Due',       data: $due,       backgroundColor: '#ef4444', borderRadius: 4 }
            ]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'top' } },
            scales: { y: { beginAtZero: true } }
        }
    });
})();
</script>
JS;
include __DIR__ . '/includes/layout_footer.php';
