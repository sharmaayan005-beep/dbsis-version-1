<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel" style="margin-bottom:16px;">
    <div class="erp-panel-header">
        <h2>Course Overview</h2>
        <div style="display:flex; gap:8px;">
            <?php if (has_permission('course.edit')): ?><a href="<?= site_url('course/edit/' . (int)$course['id']) ?>" class="erp-btn erp-btn-sm">Edit Course</a><?php endif; ?>
            <a href="<?= site_url('course') ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Back</a>
        </div>
    </div>
    <div class="erp-detail-grid">
        <div class="erp-detail-item"><small>Code</small><strong class="num" style="text-align:left;"><?= e($course['course_code'] ?: '—') ?></strong></div>
        <div class="erp-detail-item"><small>Department</small><strong><?= e($course['departmentname']) ?></strong></div>
        <div class="erp-detail-item"><small>Duration / Semesters</small><strong><?= e($course['duration'] ?? '—') ?> · <?= (int)$course['total_semesters'] ?> sems</strong></div>
        <div class="erp-detail-item"><small>Total Program Fee</small><strong class="num" style="text-align:left;">₹<?= number_format((float)$course['fee'], 2) ?></strong></div>
    </div>
</div>

<div class="erp-panel erp-panel-flush" style="margin-bottom:16px;">
    <div class="erp-panel-header">
        <h2>Fee Structure Schedule</h2>
        <?php if (has_permission('fees.view')): ?><a href="<?= site_url('fees/structures') ?>" class="erp-link">Manage Structures →</a><?php endif; ?>
    </div>
    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Semester</th><th>Title</th><th>Academic Year</th><th>Due Date</th><th class="num">Amount</th></tr></thead>
            <tbody>
            <?php if ($feeStructures): foreach ($feeStructures as $fs): ?>
                <tr>
                    <td>Semester <?= (int)$fs['semester'] ?></td>
                    <td><?= e($fs['fee_title']) ?></td>
                    <td><?= e($fs['academic_year']) ?></td>
                    <td class="num" style="text-align:left;"><?= e($fs['due_date']) ?></td>
                    <td class="num">₹<?= number_format((float)$fs['amount'], 2) ?></td>
                </tr>
            <?php endforeach; else: foreach ($splitSuggestion as $sNum => $sAmt): ?>
                <tr>
                    <td>Semester <?= (int)$sNum ?></td>
                    <td>Recommended Split (Unconfigured)</td>
                    <td>—</td>
                    <td>—</td>
                    <td class="num">₹<?= number_format((float)$sAmt, 2) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="erp-section-grid">
    <div class="erp-panel erp-panel-flush">
        <div class="erp-panel-header"><h2>Curriculum Subjects (<?= count($subjects) ?>)</h2></div>
        <div class="erp-table-wrap">
            <table class="erp-table">
                <thead><tr><th>Code &amp; Title</th><th class="num">Sem</th><th>Faculty</th></tr></thead>
                <tbody>
                <?php if ($subjects): foreach ($subjects as $sub): ?>
                    <tr>
                        <td><strong><?= e($sub['subject_code']) ?></strong> · <?= e($sub['subject_name']) ?></td>
                        <td class="num">Sem <?= (int)$sub['semester'] ?></td>
                        <td><?= e($sub['faculty_name'] ?? 'Unassigned') ?></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="3"><div class="erp-empty-state"><strong>No subjects configured</strong></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="erp-panel erp-panel-flush">
        <div class="erp-panel-header"><h2>Enrolled Students (<?= count($students) ?>)</h2></div>
        <div class="erp-table-wrap">
            <table class="erp-table">
                <thead><tr><th>Student</th><th class="num">Sem</th><th>Status</th></tr></thead>
                <tbody>
                <?php if ($students): foreach ($students as $st): ?>
                    <tr>
                        <td><a href="<?= site_url('students/profile/' . (int)$st['id']) ?>" style="color:var(--brand);text-decoration:none;"><?= e($st['fullname']) ?></a><span class="erp-cell-sub"><?= e($st['admission_no']) ?></span></td>
                        <td class="num">Sem <?= (int)$st['current_semester'] ?></td>
                        <td><span class="erp-badge <?= $st['status'] === 'Active' ? 'erp-badge-active' : 'erp-badge-muted' ?>"><?= e($st['status']) ?></span></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="3"><div class="erp-empty-state"><strong>No enrolled students</strong></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
