<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<section class="erp-stats" aria-label="Attendance summary">
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Overall Compliance</span><span class="erp-stat-icon"><?= erpIcon('clipboard-check', 15) ?></span></div><div class="erp-stat-number"><?= $totClasses > 0 ? number_format($overallPct, 1) . '%' : '—' ?></div><div class="erp-stat-note"><?= ($totClasses > 0 && $overallPct < 75) ? 'Below 75% exam threshold' : 'Good standing (>= 75%)' ?></div></div>
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Classes Attended</span><span class="erp-stat-icon"><?= erpIcon('check', 15) ?></span></div><div class="erp-stat-number"><?= $totAttended ?></div><div class="erp-stat-note">Present / Late</div></div>
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Classes Absent</span><span class="erp-stat-icon"><?= erpIcon('alert-circle', 15) ?></span></div><div class="erp-stat-number"><?= $totAbsent ?></div><div class="erp-stat-note">Out of <?= $totClasses ?> classes held</div></div>
</section>

<div class="erp-panel erp-panel-flush" style="margin-bottom:16px;">
    <div class="erp-panel-header" style="flex-wrap:wrap; gap:10px;">
        <h2>Subject-Wise Attendance</h2>
        <div style="display:flex; gap:6px; flex-wrap:wrap;">
            <?php for ($s = 1; $s <= (int)$student['total_semesters']; $s++): ?>
                <a href="<?= site_url('student/attendance?sem=' . $s) ?>" class="erp-btn <?= $semFilter === $s ? '' : 'erp-btn-secondary' ?> erp-btn-sm">Sem <?= $s ?></a>
            <?php endfor; ?>
        </div>
    </div>
    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Subject</th><th class="num">Attended</th><th class="num">Absent</th><th class="num">Held</th><th class="num">%</th><th>Status</th></tr></thead>
            <tbody>
            <?php if ($subjectRows): foreach ($subjectRows as $sr):
                $pct = (int)$sr['total_classes'] > 0 ? round(((int)$sr['attended_classes'] / (int)$sr['total_classes']) * 100, 1) : 0.0;
            ?>
                <tr>
                    <td class="erp-cell-primary"><?= e($sr['subject_code']) ?> · <?= e($sr['subject_name']) ?></td>
                    <td class="num"><?= (int)$sr['attended_classes'] ?></td>
                    <td class="num"><?= (int)$sr['absent_classes'] ?></td>
                    <td class="num"><?= (int)$sr['total_classes'] ?></td>
                    <td class="num"><strong><?= number_format($pct, 1) ?>%</strong></td>
                    <td><span class="erp-badge <?= $pct >= 75.0 ? 'erp-badge-active' : 'erp-badge-inactive' ?>"><?= $pct >= 75.0 ? 'Eligible' : 'Low' ?></span></td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="6"><div class="erp-empty-state"><strong>No attendance sessions recorded for Semester <?= $semFilter ?></strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($logs): ?>
<div class="erp-panel erp-panel-flush">
    <div class="erp-panel-header"><h2>Recent Class Attendance Log</h2></div>
    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Date</th><th>Subject</th><th>Topic</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $l): ?>
                <tr>
                    <td><?= e($l['attendance_date']) ?></td>
                    <td class="erp-cell-primary"><?= e($l['subject_code']) ?> · <?= e($l['subject_name']) ?></td>
                    <td><?= e($l['topic'] ?: '—') ?></td>
                    <td><span class="erp-badge <?= in_array($l['status'], ['Present', 'Late'], true) ? 'erp-badge-active' : 'erp-badge-inactive' ?>"><?= e($l['status']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
