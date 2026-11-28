<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<?php $sem = (int)$student['current_semester']; ?>
<section class="erp-stats" aria-label="Student portal overview">
    <div class="erp-stat-card">
        <div class="erp-stat-top"><span class="erp-stat-label">Attendance (Sem <?= $sem ?>)</span><span class="erp-stat-icon"><?= erpIcon('clipboard-check', 15) ?></span></div>
        <div class="erp-stat-number"><?= $attPct !== null ? number_format($attPct, 1) . '%' : '—' ?></div>
        <div class="erp-stat-note"><?= $attPres ?>/<?= $attTotal ?> classes<?= ($attPct !== null && $attPct < 75) ? ' · Below 75%' : '' ?></div>
    </div>
    <div class="erp-stat-card">
        <div class="erp-stat-top"><span class="erp-stat-label">Pending Fee Balance</span><span class="erp-stat-icon"><?= erpIcon('wallet', 15) ?></span></div>
        <div class="erp-stat-number">₹<?= number_format((float)$feeRow['balance_due'], 0) ?></div>
        <div class="erp-stat-note">Paid: ₹<?= number_format((float)$feeRow['total_paid'], 0) ?> / ₹<?= number_format((float)$feeRow['total_billed'], 0) ?></div>
    </div>
    <div class="erp-stat-card">
        <div class="erp-stat-top"><span class="erp-stat-label">Weekly Timetable</span><span class="erp-stat-icon"><?= erpIcon('calendar', 15) ?></span></div>
        <div class="erp-stat-number"><?= $ttCount ?></div>
        <div class="erp-stat-note"><?= count($todayClasses) ?> scheduled today (<?= e($todayDay) ?>)</div>
    </div>
    <div class="erp-stat-card">
        <div class="erp-stat-top"><span class="erp-stat-label">Online Tests</span><span class="erp-stat-icon"><?= erpIcon('book-open', 15) ?></span></div>
        <div class="erp-stat-number"><?= $otPending ?> Pending</div>
        <div class="erp-stat-note"><?= $otDone ?> completed out of <?= $otTotal ?></div>
    </div>
</section>

<div class="erp-panel" style="margin-bottom:16px;">
    <div class="erp-panel-header">
        <h2>Student Quick Links</h2>
        <span class="erp-badge erp-badge-active"><span class="erp-badge-dot"></span>Active · Sem <?= $sem ?></span>
    </div>
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:10px;">
        <a href="<?= site_url('student/tests') ?>" class="erp-quick-item">
            <span class="erp-quick-item-left"><span class="erp-quick-item-icon"><?= erpIcon('book-open', 16) ?></span><span><strong style="display:block; line-height:1.25;">Online Tests</strong><small style="display:block; font-size:12px; font-weight:400; color:var(--text-muted);">MCQ quizzes &amp; instant score</small></span></span>
            <span aria-hidden="true" style="color:var(--text-muted);">›</span>
        </a>
        <a href="<?= site_url('student/exam-form') ?>" class="erp-quick-item">
            <span class="erp-quick-item-left"><span class="erp-quick-item-icon"><?= erpIcon('sliders', 16) ?></span><span><strong style="display:block; line-height:1.25;">Exam Registration Form</strong><small style="display:block; font-size:12px; font-weight:400; color:var(--text-muted);">Submit &amp; track clearance</small></span></span>
            <span aria-hidden="true" style="color:var(--text-muted);">›</span>
        </a>
        <a href="<?= site_url('student/admit-card') ?>" class="erp-quick-item">
            <span class="erp-quick-item-left"><span class="erp-quick-item-icon"><?= erpIcon('award', 16) ?></span><span><strong style="display:block; line-height:1.25;">Admit Card (Hall Ticket)</strong><small style="display:block; font-size:12px; font-weight:400; color:var(--text-muted);">Download / print hall pass</small></span></span>
            <span aria-hidden="true" style="color:var(--text-muted);">›</span>
        </a>
        <a href="<?= site_url('student/results') ?>" class="erp-quick-item">
            <span class="erp-quick-item-left"><span class="erp-quick-item-icon"><?= erpIcon('bar-chart', 16) ?></span><span><strong style="display:block; line-height:1.25;">Results &amp; Gradesheet</strong><small style="display:block; font-size:12px; font-weight:400; color:var(--text-muted);">Marks, grades &amp; SGPA</small></span></span>
            <span aria-hidden="true" style="color:var(--text-muted);">›</span>
        </a>
    </div>
</div>

<div class="erp-section-grid">
    <div class="erp-panel erp-panel-flush">
        <div class="erp-panel-header"><h2>Today's Classes (<?= e($todayDay) ?>)</h2><a href="<?= site_url('student/timetable') ?>" class="erp-link">Full Timetable →</a></div>
        <div class="erp-table-wrap">
            <table class="erp-table">
                <thead><tr><th>Time</th><th>Subject</th><th>Room</th></tr></thead>
                <tbody>
                <?php if ($todayClasses): foreach ($todayClasses as $tc): ?>
                    <tr>
                        <td class="num" style="text-align:left;"><?= e(substr($tc['start_time'], 0, 5)) ?> – <?= e(substr($tc['end_time'], 0, 5)) ?></td>
                        <td><span class="erp-cell-primary"><?= e($tc['subject_code']) ?> · <?= e($tc['subject_name']) ?></span><span class="erp-cell-sub"><?= e($tc['faculty_name'] ?? 'Faculty TBA') ?></span></td>
                        <td><?= e($tc['room_no'] ?: '—') ?></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="3"><div class="erp-empty-state"><strong>No lectures scheduled today</strong></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="erp-panel erp-panel-flush">
        <div class="erp-panel-header"><h2>Latest Campus Notices</h2><a href="<?= site_url('student/notices') ?>" class="erp-link">All Notices →</a></div>
        <div class="erp-table-wrap">
            <table class="erp-table">
                <thead><tr><th>Notice</th><th>Category</th><th>Date</th></tr></thead>
                <tbody>
                <?php if ($notices): foreach ($notices as $n): ?>
                    <tr>
                        <td><span class="erp-cell-primary"><?= e($n['title']) ?></span><span class="erp-cell-sub"><?= e($n['notice_code']) ?></span></td>
                        <td><span class="erp-badge erp-badge-role"><?= e($n['category']) ?></span></td>
                        <td><?= e($n['publish_date']) ?></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="3"><div class="erp-empty-state"><strong>No active notices</strong></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($exams): ?>
<div class="erp-panel erp-panel-flush" style="margin-top:16px;">
    <div class="erp-panel-header"><h2>Upcoming Examinations (Sem <?= $sem ?>)</h2><a href="<?= site_url('student/exam-form') ?>" class="erp-link">Exam Forms →</a></div>
    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Exam</th><th>Window</th><th>Form Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($exams as $ex): ?>
                <tr>
                    <td class="erp-cell-primary"><?= e($ex['exam_name']) ?> <small>(<?= e($ex['exam_type']) ?>)</small></td>
                    <td><?= e($ex['start_date']) ?> to <?= e($ex['end_date']) ?></td>
                    <td><?= $ex['form_no'] ? '<span class="erp-badge erp-badge-active">' . e($ex['form_status'] . ' · ' . $ex['form_no']) . '</span>' : '<span class="erp-badge erp-badge-pending">Not Submitted</span>' ?></td>
                    <td><a href="<?= $ex['form_no'] ? site_url('student/admit-card?exam_id=' . (int)$ex['id']) : site_url('student/exam-form') ?>" class="erp-btn erp-btn-secondary erp-btn-sm"><?= $ex['form_no'] ? 'Admit Card' : 'Register' ?></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
