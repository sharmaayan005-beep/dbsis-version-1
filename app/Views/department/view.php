<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel" style="margin-bottom:16px;">
    <div class="erp-panel-header" style="flex-wrap:wrap; gap:10px;">
        <div>
            <h2>Department Overview</h2>
            <p class="erp-panel-subtitle" style="margin:2px 0 0;">Code: <?= e($dept['department_code'] ?? '—') ?> · Location: <?= e($dept['location'] ?? '—') ?></p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
            <?php if (has_permission('department.edit')): ?>
                <form method="POST" action="<?= site_url('department/view/' . (int)$dept['id']) ?>" style="display:flex; gap:6px; align-items:center; margin:0;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="assign_hod">
                    <select name="hod_faculty_id" aria-label="Appoint HOD">
                        <option value="">-- Clear / No HOD --</option>
                        <?php foreach ($faculty as $f): ?>
                            <?php if ($f['status'] === 'Active'): ?>
                                <option value="<?= (int)$f['id'] ?>" <?= (int)($dept['hod_faculty_id'] ?? 0) === (int)$f['id'] ? 'selected' : '' ?>><?= e($f['fullname']) ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="erp-btn erp-btn-sm">Appoint HOD</button>
                </form>
            <?php endif; ?>
            <a href="<?= site_url('department') ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Back</a>
        </div>
    </div>
    <div class="erp-detail-grid">
        <div class="erp-detail-item"><small>Head of Department</small><strong><?= e($dept['hod_name'] ?? 'Not Assigned') ?></strong></div>
        <div class="erp-detail-item"><small>Status</small><strong><?= e($dept['status']) ?></strong></div>
        <div class="erp-detail-item"><small>Programs</small><strong class="num" style="text-align:left;"><?= count($courses) ?></strong></div>
        <div class="erp-detail-item"><small>Faculty Count</small><strong class="num" style="text-align:left;"><?= count($faculty) ?></strong></div>
    </div>
</div>

<div class="erp-section-grid">
    <div class="erp-panel erp-panel-flush">
        <div class="erp-panel-header"><h2>Department Faculty (<?= count($faculty) ?>)</h2></div>
        <div class="erp-table-wrap">
            <table class="erp-table">
                <thead><tr><th>Faculty</th><th>Designation</th><th>Status</th></tr></thead>
                <tbody>
                <?php if ($faculty): foreach ($faculty as $f): ?>
                    <tr>
                        <td>
                            <a href="<?= site_url('faculty/view/' . (int)$f['id']) ?>" class="erp-cell-primary" style="color:var(--brand);text-decoration:none;"><?= e($f['fullname']) ?></a>
                            <?php if ((int)($dept['hod_faculty_id'] ?? 0) === (int)$f['id']): ?><span class="erp-badge erp-badge-role" style="margin-left:6px;">HOD</span><?php endif; ?>
                        </td>
                        <td><?= e($f['designation']) ?></td>
                        <td><span class="erp-badge <?= $f['status'] === 'Active' ? 'erp-badge-active' : 'erp-badge-inactive' ?>"><?= e($f['status']) ?></span></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="3"><div class="erp-empty-state"><strong>No faculty assigned</strong></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="erp-panel erp-panel-flush">
        <div class="erp-panel-header"><h2>Courses Offered (<?= count($courses) ?>)</h2></div>
        <div class="erp-table-wrap">
            <table class="erp-table">
                <thead><tr><th>Course</th><th class="num">Semesters</th><th class="num">Fee</th></tr></thead>
                <tbody>
                <?php if ($courses): foreach ($courses as $c): ?>
                    <tr>
                        <td><a href="<?= site_url('course/view/' . (int)$c['id']) ?>" class="erp-cell-primary" style="color:var(--brand);text-decoration:none;"><?= e($c['coursename']) ?></a></td>
                        <td class="num"><?= (int)$c['total_semesters'] ?></td>
                        <td class="num">₹<?= number_format((float)$c['fee'], 2) ?></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="3"><div class="erp-empty-state"><strong>No courses in this department</strong></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
