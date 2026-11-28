<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<section class="erp-stats" style="margin-bottom:16px;">
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Active Students</span></div><div class="erp-stat-number"><?= (int)($stuKpi['active_students'] ?? 0) ?></div><div class="erp-stat-note"><?= (int)($stuKpi['total_students'] ?? 0) ?> total</div></div>
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Collected Fees</span></div><div class="erp-stat-number">₹<?= number_format((float)($feeKpi['total_collected'] ?? 0), 2) ?></div><div class="erp-stat-note">Pending: ₹<?= number_format((float)($feeKpi['pending_dues'] ?? 0), 2) ?></div></div>
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Attendance Rate</span></div><div class="erp-stat-number"><?= $attPct ?>%</div></div>
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Issued Books</span></div><div class="erp-stat-number"><?= (int)($libKpi['issued_count'] ?? 0) ?></div><div class="erp-stat-note"><?= (int)($libKpi['overdue_count'] ?? 0) ?> overdue</div></div>
</section>

<div class="erp-panel" style="margin-bottom:16px;">
    <div class="erp-panel-header" style="flex-wrap:wrap; gap:10px;">
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <?php foreach (['overview' => 'Overview', 'academic' => 'Academic', 'finance' => 'Finance', 'library' => 'Library'] as $tKey => $tLabel): ?>
                <a href="<?= site_url('reports?tab=' . $tKey) ?>" class="erp-btn <?= $tab === $tKey ? '' : 'erp-btn-secondary' ?> erp-btn-sm"><?= e($tLabel) ?></a>
            <?php endforeach; ?>
        </div>
        <div style="display:flex; gap:6px; flex-wrap:wrap;">
            <a href="<?= site_url('reports/export?type=students' . $exportSuffix) ?>" class="erp-btn erp-btn-secondary erp-btn-sm">CSV Students</a>
            <a href="<?= site_url('reports/export?type=attendance_low' . $exportSuffix) ?>" class="erp-btn erp-btn-secondary erp-btn-sm">CSV Low Att</a>
            <a href="<?= site_url('reports/export?type=exam_results' . $exportSuffix) ?>" class="erp-btn erp-btn-secondary erp-btn-sm">CSV Exams</a>
            <a href="<?= site_url('reports/export?type=fees_dues' . $exportSuffix) ?>" class="erp-btn erp-btn-secondary erp-btn-sm">CSV Dues</a>
            <a href="<?= site_url('reports/export?type=fees_payments' . $exportSuffix) ?>" class="erp-btn erp-btn-secondary erp-btn-sm">CSV Payments</a>
            <a href="<?= site_url('reports/export?type=library_issues' . $exportSuffix) ?>" class="erp-btn erp-btn-secondary erp-btn-sm">CSV Library</a>
        </div>
    </div>
    <form method="GET" action="<?= site_url('reports') ?>" class="erp-filter-bar">
        <input type="hidden" name="tab" value="<?= e($tab) ?>">
        <select name="course_id">
            <option value="0">All Courses</option>
            <?php foreach ($courses as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= (int)$courseId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['coursename']) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="date_from" value="<?= e($dateFrom) ?>">
        <input type="date" name="date_to" value="<?= e($dateTo) ?>">
        <button type="submit" class="erp-btn erp-btn-secondary">Apply</button>
    </form>
</div>

<div class="erp-panel erp-panel-flush" style="margin-bottom:16px;">
    <div class="erp-panel-header"><h2>Program Enrollment Breakdown</h2></div>
    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Course</th><th>Department</th><th class="num">Total</th><th class="num">Active</th><th class="num">Graduated</th></tr></thead>
            <tbody>
            <?php foreach ($admissionsRows as $ar): ?>
                <tr>
                    <td class="erp-cell-primary"><?= e($ar['coursename']) ?></td>
                    <td><?= e($ar['departmentname'] ?? '—') ?></td>
                    <td class="num"><?= (int)$ar['total_enrolled'] ?></td>
                    <td class="num"><?= (int)$ar['active_cnt'] ?></td>
                    <td class="num"><?= (int)$ar['grad_cnt'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($tab === 'academic' || $tab === 'overview'): ?>
<div class="erp-section-grid" style="margin-bottom:16px;">
    <div class="erp-panel erp-panel-flush">
        <div class="erp-panel-header"><h2>Low Attendance (&lt; 75%)</h2></div>
        <div class="erp-table-wrap">
            <table class="erp-table">
                <thead><tr><th>Student</th><th>Course</th><th class="num">Att %</th></tr></thead>
                <tbody>
                <?php if ($lowAttendanceRows): foreach ($lowAttendanceRows as $la): ?>
                    <tr><td class="erp-cell-primary"><?= e($la['fullname']) ?> <small>(<?= e($la['admission_no']) ?>)</small></td><td><?= e($la['coursename']) ?> Sem <?= (int)$la['current_semester'] ?></td><td class="num"><span class="erp-badge erp-badge-inactive"><?= e((string)$la['pct']) ?>%</span></td></tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="3"><div class="erp-empty-state"><strong>No low attendance warnings</strong></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="erp-panel erp-panel-flush">
        <div class="erp-panel-header"><h2>Examination Summary</h2></div>
        <div class="erp-table-wrap">
            <table class="erp-table">
                <thead><tr><th>Exam</th><th class="num">Entries</th><th class="num">Pass</th><th class="num">Fail</th></tr></thead>
                <tbody>
                <?php foreach ($examSummaryRows as $es): ?>
                    <tr><td class="erp-cell-primary"><?= e($es['exam_name']) ?></td><td class="num"><?= (int)$es['entries'] ?></td><td class="num"><?= (int)$es['pass_cnt'] ?></td><td class="num"><?= (int)$es['fail_cnt'] ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($tab === 'finance' || $tab === 'overview'): ?>
<div class="erp-section-grid" style="margin-bottom:16px;">
    <div class="erp-panel erp-panel-flush">
        <div class="erp-panel-header"><h2>Course Finance Summary</h2></div>
        <div class="erp-table-wrap">
            <table class="erp-table">
                <thead><tr><th>Course</th><th class="num">Billed</th><th class="num">Collected</th><th class="num">Pending</th></tr></thead>
                <tbody>
                <?php foreach ($financeCourseRows as $fc): ?>
                    <tr><td class="erp-cell-primary"><?= e($fc['coursename']) ?></td><td class="num">₹<?= number_format((float)$fc['net_billed'], 2) ?></td><td class="num">₹<?= number_format((float)$fc['collected'], 2) ?></td><td class="num">₹<?= number_format((float)$fc['pending_due'], 2) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="erp-panel erp-panel-flush">
        <div class="erp-panel-header"><h2>Collections by Method</h2></div>
        <div class="erp-table-wrap">
            <table class="erp-table">
                <thead><tr><th>Method</th><th class="num">Txns</th><th class="num">Amount</th></tr></thead>
                <tbody>
                <?php foreach ($paymentMethodRows as $pm): ?>
                    <tr><td class="erp-cell-primary"><?= e($pm['payment_method']) ?></td><td class="num"><?= (int)$pm['tx_count'] ?></td><td class="num">₹<?= number_format((float)$pm['total_paid'], 2) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($tab === 'library' || $tab === 'overview'): ?>
<div class="erp-panel erp-panel-flush">
    <div class="erp-panel-header"><h2>Top Circulated Books</h2></div>
    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Accession</th><th>Title</th><th class="num">Total Borrows</th><th class="num">Available / Total</th></tr></thead>
            <tbody>
            <?php foreach ($topBooks as $tb): ?>
                <tr><td><?= e($tb['accession_code']) ?></td><td class="erp-cell-primary"><?= e($tb['title']) ?></td><td class="num"><?= (int)$tb['total_borrows'] ?></td><td class="num"><?= (int)$tb['available_copies'] ?> / <?= (int)$tb['total_copies'] ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
