<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel" style="margin-bottom:16px;">
    <div class="erp-panel-header">
        <div>
            <h2><?= e($fac['fullname']) ?> <?php if ((int)($fac['hod_faculty_id'] ?? 0) === (int)$fac['id']): ?><span class="erp-badge erp-badge-role" style="margin-left:6px;">HOD</span><?php endif; ?></h2>
            <p class="erp-panel-subtitle" style="margin:2px 0 0;"><?= e($fac['employee_code'] ?? ('#' . $fac['id'])) ?> · <?= e($fac['departmentname']) ?></p>
        </div>
        <div class="erp-actions">
            <?php if (has_permission('faculty.edit')): ?><a href="<?= site_url('faculty/edit/' . (int)$fac['id']) ?>" class="erp-btn erp-btn-sm"><?= erpIcon('edit', 14) ?><span>Edit</span></a><?php endif; ?>
            <a href="<?= site_url('faculty') ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Back</a>
        </div>
    </div>
    <div class="erp-detail-grid">
        <div class="erp-detail-item"><small>Email</small><strong><?= e($fac['email']) ?></strong></div>
        <div class="erp-detail-item"><small>Phone</small><strong><?= e($fac['phone'] ?: '—') ?></strong></div>
        <div class="erp-detail-item"><small>Qualification</small><strong><?= e($fac['qualification'] ?: '—') ?></strong></div>
        <div class="erp-detail-item"><small>Designation</small><strong><?= e($fac['designation']) ?></strong></div>
        <div class="erp-detail-item"><small>Joining Date</small><strong><?= e($fac['joining_date'] ?: '—') ?></strong></div>
        <div class="erp-detail-item"><small>Status</small><strong><?= e($fac['status']) ?></strong></div>
        <div class="erp-detail-item"><small>Linked ERP Account</small><strong><?= e($fac['user_email'] ?: 'Not Linked') ?></strong></div>
    </div>
</div>

<div class="erp-section-grid">
    <div class="erp-panel erp-panel-flush">
        <div class="erp-panel-header"><h2>Assigned Subjects (<?= count($subjects) ?>)</h2></div>
        <div class="erp-table-wrap">
            <table class="erp-table">
                <thead><tr><th>Code</th><th>Subject</th><th>Course</th><th class="num">Sem</th></tr></thead>
                <tbody>
                <?php if ($subjects): foreach ($subjects as $s): ?>
                    <tr>
                        <td class="num" style="text-align:left;"><?= e($s['subject_code']) ?></td>
                        <td class="erp-cell-primary"><?= e($s['subject_name']) ?></td>
                        <td><?= e($s['coursename']) ?></td>
                        <td class="num">Sem <?= (int)$s['semester'] ?></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="4"><div class="erp-empty-state"><strong>No subjects assigned</strong></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="erp-panel erp-panel-flush">
        <div class="erp-panel-header"><h2>Courses & Library Loans</h2></div>
        <div class="erp-table-wrap">
            <table class="erp-table">
                <thead><tr><th>Assigned Course</th><th>Duration</th></tr></thead>
                <tbody>
                <?php if ($courses): foreach ($courses as $c): ?>
                    <tr>
                        <td class="erp-cell-primary"><?= e($c['coursename']) ?></td>
                        <td><?= (int)$c['duration'] ?> yrs (<?= (int)$c['total_semesters'] ?> sems)</td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="2"><div class="erp-empty-state"><strong>No courses linked</strong></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($loans): ?>
            <div class="erp-panel-header" style="border-top:1px solid var(--border-subtle);"><h2>Recent Library Loans</h2></div>
            <div class="erp-table-wrap">
                <table class="erp-table">
                    <thead><tr><th>Book</th><th>Due</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($loans as $l): ?>
                        <tr>
                            <td class="erp-cell-primary"><?= e($l['title']) ?></td>
                            <td><?= e($l['due_date']) ?></td>
                            <td><span class="erp-badge <?= $l['status'] === 'Returned' ? 'erp-badge-active' : 'erp-badge-pending' ?>"><?= e($l['status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
