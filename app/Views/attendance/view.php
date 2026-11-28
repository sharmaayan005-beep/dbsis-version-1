<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<section class="erp-stats" aria-label="Session breakdown">
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Present</span></div><div class="erp-stat-number"><?= $counts['Present'] ?></div></div>
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Absent</span></div><div class="erp-stat-number"><?= $counts['Absent'] ?></div></div>
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Late</span></div><div class="erp-stat-number"><?= $counts['Late'] ?></div></div>
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Excused</span></div><div class="erp-stat-number"><?= $counts['Excused'] ?></div></div>
</section>

<div class="erp-panel" style="margin-bottom:16px;">
    <div class="erp-detail-grid">
        <div class="erp-detail-item"><small>Subject</small><strong><?= e($session['subject_code']) ?> · <?= e($session['subject_name']) ?></strong></div>
        <div class="erp-detail-item"><small>Faculty</small><strong><?= e($session['faculty_name'] ?: '—') ?></strong></div>
        <div class="erp-detail-item"><small>Topic</small><strong><?= e($session['topic'] ?: '—') ?></strong></div>
        <div class="erp-detail-item"><small>Course</small><strong><?= e($session['coursename']) ?> · Sem <?= (int)$session['semester'] ?></strong></div>
    </div>
</div>

<div class="erp-panel erp-panel-flush">
    <div class="erp-panel-header"><h2>Student Attendance Sheet (<?= count($records) ?>)</h2></div>
    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Roll / Admission</th><th>Student</th><th>Status</th><th>Remarks</th></tr></thead>
            <tbody>
            <?php foreach ($records as $r): ?>
                <tr>
                    <td class="num" style="text-align:left;"><?= e($r['roll_no'] ?: $r['admission_no']) ?></td>
                    <td class="erp-cell-primary"><?= e($r['fullname']) ?></td>
                    <td><span class="erp-badge <?= in_array($r['status'], ['Present', 'Late'], true) ? 'erp-badge-active' : ($r['status'] === 'Absent' ? 'erp-badge-inactive' : 'erp-badge-pending') ?>"><?= e($r['status']) ?></span></td>
                    <td><?= e($r['remarks'] ?: '—') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
