<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
requireLogin();
$pageTitle = 'Students';
$pdo = db();

$students = $pdo->query("SELECT * FROM students ORDER BY status = 'active' DESC, name")->fetchAll();

include __DIR__ . '/includes/layout_header.php';
?>

<div class="page-actions">
    <div><h2>Students</h2><div class="sub"><?= count($students) ?> student(s) enrolled</div></div>
    <?php if (isAdmin()): ?>
    <button class="btn btn-primary btn-sm" onclick="openStudentModal()">
        <i class="fas fa-plus me-1"></i> Add Student
    </button>
    <?php endif; ?>
</div>

<div class="card">
    <?php if ($students): ?>
    <div class="table-responsive">
        <table class="table">
            <thead><tr>
                <th>#</th><th>Name</th><th>Class</th><th>Phone</th><th>Guardian Phone</th><th>Monthly Fee</th><th>Status</th>
                <?php if (isAdmin()): ?><th>Actions</th><?php endif; ?>
            </tr></thead>
            <tbody>
            <?php foreach ($students as $idx => $s): ?>
            <tr>
                <td class="text-muted"><?= $idx + 1 ?></td>
                <td class="fw-600"><?= sanitize($s['name']) ?></td>
                <td class="text-muted fs-13"><?= sanitize($s['class_name'] ?? '') ?></td>
                <td class="text-muted fs-13"><?= sanitize($s['phone'] ?? '') ?></td>
                <td class="text-muted fs-13"><?= sanitize($s['guardian_phone'] ?? '') ?></td>
                <td class="amount-neutral"><?= formatMoney($s['monthly_fee']) ?></td>
                <td><span class="badge <?= studentBadgeClass($s['status']) ?>"><?= ucfirst($s['status']) ?></span></td>
                <?php if (isAdmin()): ?>
                <td>
                    <div class="d-flex gap-1">
                        <button class="btn-act btn-edit" onclick="openStudentModal(<?= $s['id'] ?>)" title="Edit"><i class="fas fa-edit"></i></button>
                        <button class="btn-act btn-delete" onclick="deleteStudent(<?= $s['id'] ?>)" title="Delete"><i class="fas fa-trash"></i></button>
                    </div>
                </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state"><div class="es-icon"><i class="fas fa-user-graduate"></i></div><p>No students yet. Add your first student!</p></div>
    <?php endif; ?>
</div>

<!-- ══ Student Modal ══ -->
<div class="modal fade" id="studentModal" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title" id="studentModalTitle">Add Student</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="studentForm" onsubmit="submitStudentForm(event)">
            <div class="modal-body">
                <input type="hidden" name="id" id="stuId">
                <div class="mb-3">
                    <label class="form-label">Student Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="stuName" class="form-control" placeholder="Full name" required>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Class</label>
                        <input type="text" name="class_name" id="stuClass" class="form-control" placeholder="e.g. Class 9, HSC 1st Year">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Monthly Fee <span class="text-danger">*</span></label>
                        <input type="number" name="monthly_fee" id="stuFee" class="form-control" placeholder="0.00" min="0" step="0.01" required>
                    </div>
                </div>
                <div class="row g-3 mt-0">
                    <div class="col-md-6">
                        <label class="form-label">Student Phone</label>
                        <input type="text" name="phone" id="stuPhone" class="form-control" placeholder="01XXXXXXXXX">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Guardian Phone</label>
                        <input type="text" name="guardian_phone" id="stuGuardianPhone" class="form-control" placeholder="01XXXXXXXXX">
                    </div>
                </div>
                <div class="mb-3 mt-3">
                    <label class="form-label">Address</label>
                    <textarea name="address" id="stuAddress" class="form-control" rows="2" placeholder="Optional"></textarea>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Admission Date</label>
                        <input type="date" name="admission_date" id="stuAdmission" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Status</label>
                        <select name="status" id="stuStatus" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div id="stuAlert" class="mt-3"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm" id="stuSubmitBtn">Save Student</button>
            </div>
        </form>
    </div></div>
</div>

<?php
$studentsJson = json_encode($students);
$extraJs = <<<JS
<script>
const STUDENTS_DATA = $studentsJson;

function openStudentModal(id = null) {
    const modal = new bootstrap.Modal('#studentModal');
    const form  = document.getElementById('studentForm');
    form.reset();
    document.getElementById('stuAlert').innerHTML = '';
    document.getElementById('stuId').value = '';

    if (id) {
        const s = STUDENTS_DATA.find(x => x.id == id);
        if (!s) return;
        document.getElementById('studentModalTitle').textContent = 'Edit Student';
        document.getElementById('stuSubmitBtn').textContent      = 'Update Student';
        document.getElementById('stuId').value             = s.id;
        document.getElementById('stuName').value           = s.name;
        document.getElementById('stuClass').value          = s.class_name || '';
        document.getElementById('stuFee').value             = s.monthly_fee;
        document.getElementById('stuPhone').value           = s.phone || '';
        document.getElementById('stuGuardianPhone').value  = s.guardian_phone || '';
        document.getElementById('stuAddress').value         = s.address || '';
        document.getElementById('stuAdmission').value       = s.admission_date || '';
        document.getElementById('stuStatus').value          = s.status;
    } else {
        document.getElementById('studentModalTitle').textContent = 'Add Student';
        document.getElementById('stuSubmitBtn').textContent      = 'Save Student';
        document.getElementById('stuAdmission').value = new Date().toISOString().slice(0,10);
    }
    modal.show();
}

async function submitStudentForm(e) {
    e.preventDefault();
    const data = formData(e.target);
    const url  = data.id ? '/ajax/students.php?action=edit' : '/ajax/students.php?action=add';
    const btn  = e.target.querySelector('[type=submit]');
    btn.disabled = true;
    const res = await apiPost(url, data);
    btn.disabled = false;
    if (res.success) {
        bootstrap.Modal.getInstance('#studentModal').hide();
        showToast(res.message, 'success');
        setTimeout(reloadPage, 500);
    } else {
        document.getElementById('stuAlert').innerHTML = '<div class="alert alert-danger py-2 mt-2">' + res.message + '</div>';
    }
}

async function deleteStudent(id) {
    if (!confirmAction('Delete this student? Their fee and attendance history will also be removed.')) return;
    const res = await apiPost('/ajax/students.php?action=delete', { id });
    if (res.success) { showToast(res.message, 'success'); setTimeout(reloadPage, 500); }
    else showToast(res.message, 'danger');
}
</script>
JS;
include __DIR__ . '/includes/layout_footer.php';
