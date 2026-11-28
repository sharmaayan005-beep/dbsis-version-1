<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<?php if ($error): ?><div class="erp-alert erp-alert-error" style="margin-bottom:16px;"><?= e($error) ?></div><?php endif; ?>

<section class="erp-stats" style="margin-bottom:16px;">
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Fee Clearance (≤ Sem <?= (int)$student['current_semester'] ?>)</span></div><div class="erp-stat-number"><?= $feeCleared ? 'Cleared' : 'Pending ₹' . number_format($pendingDue, 0) ?></div><div class="erp-stat-note"><?= $feeCleared ? 'Eligible for instant approval' : 'Requires admin clearance' ?></div></div>
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Semester Attendance</span></div><div class="erp-stat-number"><?= $attPct !== null ? number_format($attPct, 1) . '%' : '—' ?></div><div class="erp-stat-note"><?= ($attPct === null || $attPct >= 75) ? 'Meets 75% norm' : 'Below 75% attendance' ?></div></div>
</section>

<div class="erp-panel erp-panel-flush">
    <div class="erp-panel-header"><h2>Examinations For <?= e($student['coursename']) ?> · Sem <?= (int)$student['current_semester'] ?></h2></div>
    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Examination</th><th>Dates</th><th>Form #</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php if ($exams): foreach ($exams as $ex): ?>
                <tr>
                    <td><div class="erp-cell-primary"><?= e($ex['exam_name']) ?></div><span class="erp-cell-sub"><?= e($ex['exam_type']) ?> · <?= e($ex['academic_year']) ?></span></td>
                    <td><?= e($ex['start_date']) ?> to <?= e($ex['end_date']) ?></td>
                    <td class="num" style="text-align:left;"><?= e($ex['form_no'] ?: 'Not Registered') ?></td>
                    <td>
                        <?php if ($ex['form_no']): ?>
                            <span class="erp-badge <?= $ex['form_status'] === 'Approved' ? 'erp-badge-active' : ($ex['form_status'] === 'Rejected' ? 'erp-badge-inactive' : 'erp-badge-pending') ?>"><?= e($ex['form_status']) ?></span>
                        <?php else: ?>
                            <span class="erp-badge erp-badge-role">Open</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($ex['form_no']): ?>
                            <a href="<?= site_url('student/admit-card?exam_id=' . (int)$ex['id']) ?>" class="erp-btn erp-btn-info erp-btn-sm">Admit Card</a>
                        <?php else: ?>
                            <form method="POST" action="<?= site_url('student/exam-form') ?>" style="display:flex; gap:6px; align-items:center; margin:0;">
                                <?= csrf_field() ?><input type="hidden" name="exam_id" value="<?= (int)$ex['id'] ?>">
                                <input type="text" name="remarks" placeholder="Optional note" style="max-width:140px; padding:4px 8px;">
                                <button type="submit" class="erp-btn erp-btn-sm">Submit Form</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="5"><div class="erp-empty-state"><strong>No examinations configured for your semester</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
