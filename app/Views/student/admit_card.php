<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<?php if (!$formRow): ?>
<div class="erp-panel">
    <div class="erp-empty-state">
        <strong>No active Admit Card available yet</strong>
        <p>Please submit an Examination Registration Form first to generate your Admit Card.</p>
        <a href="<?= site_url('student/exam-form') ?>" class="erp-btn">Open Exam Form</a>
    </div>
</div>
<?php else: ?>
<div class="erp-panel" style="max-width:860px;">
    <div class="erp-panel-header" style="border-bottom:2px solid var(--border-subtle); padding-bottom:14px;">
        <div>
            <h2>DBSIS College · Examination Admit Card</h2>
            <p class="erp-panel-subtitle" style="margin:2px 0 0;"><?= e($formRow['exam_name']) ?> (<?= e($formRow['exam_type']) ?> · <?= e($formRow['academic_year']) ?>)</p>
        </div>
        <span class="erp-badge <?= $formRow['status'] === 'Approved' ? 'erp-badge-active' : 'erp-badge-role' ?>"><?= e($formRow['status']) ?> · <?= e($formRow['form_no']) ?></span>
    </div>

    <div class="erp-detail-grid" style="margin:16px 0;">
        <div class="erp-detail-item"><small>Candidate Name</small><strong><?= e($student['fullname']) ?></strong></div>
        <div class="erp-detail-item"><small>Admission No</small><strong class="num" style="text-align:left;"><?= e($student['admission_no']) ?></strong></div>
        <div class="erp-detail-item"><small>Roll Number</small><strong><?= e($student['roll_no'] ?: '—') ?></strong></div>
        <div class="erp-detail-item"><small>Course / Semester</small><strong><?= e($student['coursename']) ?> · Sem <?= (int)$formRow['semester'] ?></strong></div>
        <div class="erp-detail-item"><small>Fee Clearance</small><strong><?= !empty($formRow['fee_cleared_snapshot']) ? 'Cleared' : 'Pending Review' ?></strong></div>
        <div class="erp-detail-item"><small>Attendance</small><strong><?= $formRow['attendance_pct_snapshot'] !== null ? number_format((float)$formRow['attendance_pct_snapshot'], 1) . '%' : '—' ?></strong></div>
    </div>

    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Date &amp; Time</th><th>Subject</th><th>Room</th></tr></thead>
            <tbody>
            <?php if ($scheduleRows): foreach ($scheduleRows as $sr): ?>
                <tr>
                    <td><?= e($sr['exam_date']) ?> · <?= e(substr($sr['start_time'], 0, 5)) ?>–<?= e(substr($sr['end_time'], 0, 5)) ?></td>
                    <td class="erp-cell-primary"><?= e($sr['subject_code']) ?> · <?= e($sr['subject_name']) ?></td>
                    <td><?= e($sr['room_no'] ?: 'TBA') ?></td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="3"><div class="erp-empty-state"><strong>Date-sheet slots not published yet</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
