<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel" style="margin-bottom:16px;">
    <div class="erp-panel-header" style="flex-wrap:wrap; gap:10px;">
        <div>
            <h2>Student Profile &amp; Semester Filter</h2>
            <p class="erp-panel-subtitle" style="margin:2px 0 0;"><?= e($student['admission_no']) ?> · <?= e($student['departmentname']) ?> · <?= e($student['coursename']) ?></p>
        </div>
        <form method="GET" action="<?= site_url('students/profile/' . (int)$student['id']) ?>" style="display:flex; gap:8px; align-items:center; margin:0;">
            <select name="sem" onchange="this.form.submit()">
                <option value="0" <?= $semFilter === 0 ? 'selected' : '' ?>>All Semesters</option>
                <?php for ($s = 1; $s <= (int)$student['total_semesters']; $s++): ?>
                    <option value="<?= $s ?>" <?= $semFilter === $s ? 'selected' : '' ?>>Semester <?= $s ?></option>
                <?php endfor; ?>
            </select>
        </form>
    </div>
    <div class="erp-detail-grid">
        <div class="erp-detail-item"><small>Email</small><strong><?= e($student['email']) ?></strong></div>
        <div class="erp-detail-item"><small>Phone</small><strong><?= e($student['phone'] ?: '—') ?></strong></div>
        <div class="erp-detail-item"><small>Roll Number</small><strong><?= e($student['roll_no'] ?: '—') ?></strong></div>
        <div class="erp-detail-item"><small>Current Semester</small><strong>Semester <?= (int)$student['current_semester'] ?> / <?= (int)$student['total_semesters'] ?></strong></div>
        <div class="erp-detail-item"><small>Admission Date</small><strong><?= e($student['admission_date']) ?></strong></div>
        <div class="erp-detail-item"><small>Status</small><strong><?= e($student['status']) ?></strong></div>
        <div class="erp-detail-item"><small>Guardian</small><strong><?= e(($student['guardian_name'] ?: '—') . ($student['guardian_phone'] ? ' (' . $student['guardian_phone'] . ')' : '')) ?></strong></div>
        <div class="erp-detail-item"><small>Student Portal</small><strong><?= !empty($student['portal_enabled']) ? 'Enabled' : 'Disabled' ?></strong></div>
    </div>
</div>

<?php
$attHeld = (int)($attSummary['total_classes'] ?? 0);
$attPres = (int)($attSummary['attended_classes'] ?? 0);
$attPct = $attHeld > 0 ? round(($attPres / $attHeld) * 100, 1) : 0;
?>
<section class="erp-stats" style="margin-bottom:16px;">
    <?php if ($scopes['attendance']): ?>
        <div class="erp-stat-card">
            <div class="erp-stat-top"><span class="erp-stat-label">Attendance</span><span class="erp-stat-icon"><?= erpIcon('clipboard-check', 15) ?></span></div>
            <div class="erp-stat-number"><?= $attPct ?>%</div>
            <div class="erp-stat-note"><?= $attPres ?> / <?= $attHeld ?> sessions</div>
        </div>
    <?php endif; ?>
    <?php if ($scopes['fees']): ?>
        <div class="erp-stat-card">
            <div class="erp-stat-top"><span class="erp-stat-label">Fees Billed</span><span class="erp-stat-icon"><?= erpIcon('wallet', 15) ?></span></div>
            <div class="erp-stat-number">₹<?= number_format($feeTotals['billed'], 2) ?></div>
            <div class="erp-stat-note">Paid: ₹<?= number_format($feeTotals['paid'], 2) ?> · Due: ₹<?= number_format($feeTotals['due'], 2) ?></div>
        </div>
    <?php endif; ?>
    <div class="erp-stat-card">
        <div class="erp-stat-top"><span class="erp-stat-label">Recorded Semesters</span><span class="erp-stat-icon"><?= erpIcon('layers', 15) ?></span></div>
        <div class="erp-stat-number"><?= count($semesterHistory) ?></div>
        <div class="erp-stat-note">Current: Sem <?= (int)$student['current_semester'] ?></div>
    </div>
</section>

<div class="erp-panel erp-panel-flush" style="margin-bottom:16px;">
    <div class="erp-panel-header"><h2>Semester History</h2></div>
    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Semester</th><th>Academic Year</th><th>Term Status</th>
                    <?php if ($scopes['attendance']): ?><th class="num">Attendance</th><?php endif; ?>
                    <?php if ($scopes['exams']): ?><th class="num">SGPA</th><?php endif; ?>
                    <?php if ($scopes['fees']): ?><th class="num">Billed</th><th class="num">Due</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php if ($semesterHistory): foreach ($semesterHistory as $sh): ?>
                <tr>
                    <td class="erp-cell-primary">Semester <?= (int)$sh['semester'] ?></td>
                    <td><?= e($sh['academic_year']) ?></td>
                    <td><span class="erp-badge erp-badge-role"><?= e($sh['enrollment_status']) ?></span></td>
                    <?php if ($scopes['attendance']): ?><td class="num"><?= $sh['attendance_pct'] !== null ? number_format((float)$sh['attendance_pct'], 1) . '%' : '—' ?></td><?php endif; ?>
                    <?php if ($scopes['exams']): ?><td class="num"><?= $sh['sgpa'] !== null ? number_format((float)$sh['sgpa'], 2) : '—' ?></td><?php endif; ?>
                    <?php if ($scopes['fees']): ?><td class="num">₹<?= number_format((float)$sh['fees_billed'], 2) ?></td><td class="num">₹<?= number_format((float)$sh['fees_balance'], 2) ?></td><?php endif; ?>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="7"><div class="erp-empty-state"><strong>No semester records</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($scopes['exams']): ?>
<div class="erp-panel erp-panel-flush" style="margin-bottom:16px;">
    <div class="erp-panel-header"><h2>Recent Examination Results</h2></div>
    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Exam</th><th>Subject</th><th class="num">Sem</th><th class="num">Marks</th><th>Grade</th><th>Result</th></tr></thead>
            <tbody>
            <?php if ($examResults): foreach ($examResults as $er): ?>
                <tr>
                    <td class="erp-cell-primary"><?= e($er['exam_name']) ?></td>
                    <td><?= e($er['subject_code'] . ' — ' . $er['subject_name']) ?></td>
                    <td class="num">Sem <?= (int)$er['exam_semester'] ?></td>
                    <td class="num"><?= (float)$er['marks_obtained'] ?> / <?= (float)$er['max_marks'] ?></td>
                    <td><?= e($er['grade'] ?: '—') ?></td>
                    <td><span class="erp-badge <?= $er['result_status'] === 'Pass' ? 'erp-badge-active' : 'erp-badge-inactive' ?>"><?= e($er['result_status']) ?></span></td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="6"><div class="erp-empty-state"><strong>No exam marks recorded</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php if ($scopes['fees']): ?>
<div class="erp-section-grid">
    <div class="erp-panel erp-panel-flush">
        <div class="erp-panel-header"><h2>Fee Invoices</h2></div>
        <div class="erp-table-wrap">
            <table class="erp-table">
                <thead><tr><th>Invoice</th><th>Title</th><th class="num">Sem</th><th class="num">Net</th><th class="num">Paid</th><th>Status</th></tr></thead>
                <tbody>
                <?php if ($studentFees): foreach ($studentFees as $sf): ?>
                    <tr>
                        <td class="num" style="text-align:left;"><?= e($sf['invoice_no']) ?></td>
                        <td class="erp-cell-primary"><?= e($sf['fee_title']) ?></td>
                        <td class="num">Sem <?= (int)$sf['semester'] ?></td>
                        <td class="num">₹<?= number_format((float)$sf['net_amount'], 2) ?></td>
                        <td class="num">₹<?= number_format((float)$sf['paid_amount'], 2) ?></td>
                        <td><span class="erp-badge <?= $sf['status'] === 'Paid' ? 'erp-badge-active' : 'erp-badge-pending' ?>"><?= e($sf['status']) ?></span></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="6"><div class="erp-empty-state"><strong>No fee invoices</strong></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="erp-panel erp-panel-flush">
        <div class="erp-panel-header"><h2>Recent Payments</h2></div>
        <div class="erp-table-wrap">
            <table class="erp-table">
                <thead><tr><th>Receipt</th><th>Fee</th><th class="num">Amount</th><th>Date</th></tr></thead>
                <tbody>
                <?php if ($studentPayments): foreach ($studentPayments as $sp): ?>
                    <tr>
                        <td><a href="<?= site_url('fees/receipt/' . (int)$sp['id']) ?>" style="color:var(--brand);text-decoration:none;"><?= e($sp['receipt_no']) ?></a></td>
                        <td><?= e($sp['fee_title']) ?></td>
                        <td class="num">₹<?= number_format((float)($sp['amount_paid'] ?? 0), 2) ?></td>
                        <td><?= e(substr((string)$sp['payment_date'], 0, 10)) ?></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="4"><div class="erp-empty-state"><strong>No payments yet</strong></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
