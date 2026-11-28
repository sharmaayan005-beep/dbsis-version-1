<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel" style="margin-bottom:16px;">
    <form method="GET" action="<?= site_url('examination/marks') ?>" class="erp-form-grid">
        <div class="erp-field">
            <label>Examination</label>
            <select name="exam_id" onchange="this.form.submit()">
                <?php foreach ($exams as $ex): ?>
                    <option value="<?= (int)$ex['id'] ?>" <?= (int)$examId === (int)$ex['id'] ? 'selected' : '' ?>><?= e($ex['exam_name']) ?> (<?= e($ex['coursename']) ?> Sem <?= (int)$ex['semester'] ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="erp-field">
            <label>Scheduled Subject</label>
            <select name="subject_id" onchange="this.form.submit()">
                <?php foreach ($schedules as $sc): ?>
                    <option value="<?= (int)$sc['subject_id'] ?>" <?= (int)$subjectId === (int)$sc['subject_id'] ? 'selected' : '' ?>><?= e($sc['subject_code']) ?> · <?= e($sc['subject_name']) ?> (Max <?= (int)$sc['max_marks'] ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
</div>

<?php if ($error): ?><div class="erp-alert erp-alert-error" style="margin-bottom:16px;"><?= e($error) ?></div><?php endif; ?>

<?php if ($exam && $selectedSched): ?>
<div class="erp-panel erp-panel-flush">
    <div class="erp-panel-header">
        <h2><?= e($selectedSched['subject_code']) ?> · <?= e($selectedSched['subject_name']) ?> (Max: <?= (int)$selectedSched['max_marks'] ?>, Pass: <?= (int)$selectedSched['pass_marks'] ?>)</h2>
    </div>
    <form method="POST" action="<?= site_url('examination/marks?exam_id=' . (int)$examId . '&subject_id=' . (int)$subjectId) ?>" style="padding:18px;" data-dirty-guard="true">
        <?= csrf_field() ?>
        <div class="erp-table-wrap">
            <table class="erp-table">
                <thead><tr><th>Roll / Admission</th><th>Student</th><th>Marks (0–<?= (int)$selectedSched['max_marks'] ?>)</th><th>Absent</th><th>Current Grade</th><th>Remarks</th></tr></thead>
                <tbody>
                <?php if ($students): foreach ($students as $st): $ex = $existingResults[(int)$st['id']] ?? null; ?>
                    <tr>
                        <td class="num" style="text-align:left;"><?= e($st['roll_no'] ?: $st['admission_no']) ?></td>
                        <td class="erp-cell-primary"><?= e($st['fullname']) ?></td>
                        <td><input type="number" step="0.5" min="0" max="<?= (int)$selectedSched['max_marks'] ?>" name="marks[<?= (int)$st['id'] ?>]" value="<?= e($ex ? (string)$ex['marks_obtained'] : '0') ?>" style="max-width:110px;"></td>
                        <td><input type="checkbox" name="absent[<?= (int)$st['id'] ?>]" value="1" <?= !empty($ex['is_absent']) ? 'checked' : '' ?>></td>
                        <td><?= $ex ? '<span class="erp-badge ' . ($ex['result_status'] === 'Pass' ? 'erp-badge-active' : 'erp-badge-inactive') . '">' . e($ex['grade'] . ' (' . $ex['result_status'] . ')') . '</span>' : '—' ?></td>
                        <td><input type="text" name="remarks[<?= (int)$st['id'] ?>]" value="<?= e($ex['remarks'] ?? '') ?>"></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="6"><div class="erp-empty-state"><strong>No active students in this cohort</strong></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($students): ?><div class="erp-form-actions" style="margin-top:16px;"><button type="submit" class="erp-btn">Save Marks &amp; Compute Grades</button></div><?php endif; ?>
    </form>
</div>
<?php else: ?>
<div class="erp-panel"><div class="erp-empty-state"><strong>Select an exam with at least one scheduled subject</strong></div></div>
<?php endif; ?>
<?= $this->endSection() ?>
