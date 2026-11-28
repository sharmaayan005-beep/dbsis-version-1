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
                </tr>
            </thead>
            <tbody>
            <?php if ($students): foreach ($students as $st):
                $totObt = 0.0; $totMax = 0.0;
            ?>
                <tr>
                    <td class="num" style="text-align:left;"><?= e($st['roll_no'] ?: $st['admission_no']) ?></td>
                    <td class="erp-cell-primary"><a href="<?= site_url('examination/results?exam_id=' . (int)$examId . '&student_id=' . (int)$st['id']) ?>" style="color:var(--brand);text-decoration:none;"><?= e($st['fullname']) ?></a></td>
                    <?php foreach ($schedules as $sc):
                        $r = $matrix[(int)$st['id']][(int)$sc['subject_id']] ?? null;
                        $totMax += (float)$sc['max_marks'];
                        if ($r) $totObt += (float)$r['marks_obtained'];
                    ?>
                        <td class="num">
                            <?php if ($r): ?>
                                <?= $r['is_absent'] ? 'AB' : number_format((float)$r['marks_obtained'], 1) ?> <small>(<?= e($r['grade']) ?>)</small>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="num"><strong><?= number_format($totObt, 1) ?></strong> / <?= number_format($totMax, 0) ?></td>
                    <td class="num"><?= $totMax > 0 ? number_format(($totObt / $totMax) * 100, 1) . '%' : '—' ?></td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="<?= 4 + count($schedules) ?>"><div class="erp-empty-state"><strong>No students found</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
