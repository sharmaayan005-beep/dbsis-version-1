<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel no-print" style="margin-bottom:16px;">
    <form method="GET" action="<?= site_url('examination/results') ?>" class="erp-filter-bar">
        <select name="exam_id" onchange="this.form.submit()">
            <option value="">-- Select Examination --</option>
            <?php foreach ($exams as $ex): ?>
                <option value="<?= (int)$ex['id'] ?>" <?= (int)$examId === (int)$ex['id'] ? 'selected' : '' ?>><?= e($ex['exam_name']) ?> (<?= e($ex['coursename']) ?> Sem <?= (int)$ex['semester'] ?>)</option>
            <?php endforeach; ?>
        </select>
        <?php if ($studentId > 0): ?><a href="<?= site_url('examination/results?exam_id=' . (int)$examId) ?>" class="erp-btn erp-btn-secondary">Show All Students</a><?php endif; ?>
    </form>
</div>

<?php if ($exam): ?>
<section class="erp-stats no-print" aria-label="Result summary">
    <div class="erp-stat-card">
        <div class="erp-stat-top"><span class="erp-stat-label">Cohort Students</span><span class="erp-stat-icon"><?= erpIcon('users', 15) ?></span></div>
        <div class="erp-stat-number"><?= (int)($cohortStats['students'] ?? count($students)) ?></div>
        <div class="erp-stat-note"><?= count($schedules) ?> scheduled paper(s)</div>
    </div>
    <div class="erp-stat-card">
        <div class="erp-stat-top"><span class="erp-stat-label">Passed All Papers</span><span class="erp-stat-icon"><?= erpIcon('check-circle', 15) ?></span></div>
        <div class="erp-stat-number"><?= (int)($cohortStats['passed'] ?? 0) ?></div>
        <div class="erp-stat-note">Cleared all scheduled subjects</div>
    </div>
    <div class="erp-stat-card">
        <div class="erp-stat-top"><span class="erp-stat-label">Needs Review / Failed</span><span class="erp-stat-icon"><?= erpIcon('alert-circle', 15) ?></span></div>
        <div class="erp-stat-number"><?= (int)($cohortStats['failed'] ?? 0) ?></div>
        <div class="erp-stat-note">One or more Fail / AB entries</div>
    </div>
    <div class="erp-stat-card">
        <div class="erp-stat-top"><span class="erp-stat-label">Grading Pending</span><span class="erp-stat-icon"><?= erpIcon('clock', 15) ?></span></div>
        <div class="erp-stat-number"><?= (int)($cohortStats['pending'] ?? 0) ?></div>
        <div class="erp-stat-note">Awaiting complete marks entry</div>
    </div>
</section>

<div class="erp-panel erp-panel-flush">
    <div class="erp-panel-header"><h2>Consolidated Marksheet — <?= e($exam['exam_name']) ?></h2></div>
    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Roll / Admission</th>
                    <th>Student</th>
                    <?php foreach ($schedules as $sc): ?>
                        <th class="num"><?= e($sc['subject_code']) ?> (<?= (int)$sc['max_marks'] ?>)</th>
                    <?php endforeach; ?>
                    <th class="num">Total</th>
                    <th class="num">%</th>
                    <th>Summary</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($students): foreach ($students as $st):
                $totObt = 0.0;
                $totMax = 0.0;
                $gradedCount = 0;
                $hasFail = false;
            ?>
                <tr>
                    <td class="num" style="text-align:left;"><?= e($st['roll_no'] ?: $st['admission_no']) ?></td>
                    <td class="erp-cell-primary"><a href="<?= site_url('examination/results?exam_id=' . (int)$examId . '&student_id=' . (int)$st['id']) ?>" style="color:var(--brand);text-decoration:none;"><?= e($st['fullname']) ?></a></td>
                    <?php foreach ($schedules as $sc):
                        $r = $matrix[(int)$st['id']][(int)$sc['subject_id']] ?? null;
                        $totMax += (float)$sc['max_marks'];
                        if ($r) {
                            $gradedCount++;
                            $totObt += (float)$r['marks_obtained'];
                            if ($r['result_status'] !== 'Pass') {
                                $hasFail = true;
                            }
                        }
                    ?>
                        <td class="num">
                            <?php if ($r): ?>
                                <?= $r['is_absent'] ? 'AB' : number_format((float)$r['marks_obtained'], 1) ?> <small>(<?= e($r['grade']) ?>)</small>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="num"><strong><?= number_format($totObt, 1) ?></strong> / <?= number_format($totMax, 0) ?></td>
                    <td class="num"><?= $totMax > 0 ? number_format(($totObt / $totMax) * 100, 1) . '%' : '—' ?></td>
                    <td>
                        <?php if (!$schedules || $gradedCount < count($schedules)): ?>
                            <span class="erp-badge erp-badge-pending">Pending</span>
                        <?php elseif ($hasFail): ?>
                            <span class="erp-badge erp-badge-inactive">Fail</span>
                        <?php else: ?>
                            <span class="erp-badge erp-badge-active">Pass</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="<?= 5 + count($schedules) ?>"><div class="erp-empty-state"><strong>No students found</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
