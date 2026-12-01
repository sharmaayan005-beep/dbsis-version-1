<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel" style="margin-bottom:16px;">
    <form method="GET" action="<?= site_url('examination/marks') ?>" class="erp-form-grid">
        <div class="erp-field">
            <label for="marks_exam_id">Examination</label>
            <select id="marks_exam_id" name="exam_id" onchange="this.form.submit()">
                <?php foreach ($exams as $ex): ?>
                    <option value="<?= (int)$ex['id'] ?>" <?= (int)$examId === (int)$ex['id'] ? 'selected' : '' ?>><?= e($ex['exam_name']) ?> (<?= e($ex['coursename']) ?> Sem <?= (int)$ex['semester'] ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="erp-field">
            <label for="marks_subject_id">Scheduled Subject</label>
            <select id="marks_subject_id" name="subject_id" onchange="this.form.submit()">
                <?php foreach ($schedules as $sc): ?>
                    <option value="<?= (int)$sc['subject_id'] ?>" <?= (int)$subjectId === (int)$sc['subject_id'] ? 'selected' : '' ?>><?= e($sc['subject_code']) ?> · <?= e($sc['subject_name']) ?> (Max <?= (int)$sc['max_marks'] ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
</div>

<?php if ($error): ?><div class="erp-alert erp-alert-error" role="alert"><?= erpIcon('alert-circle', 16) ?><span><?= e($error) ?></span></div><?php endif; ?>

<?php if ($exam && $selectedSched): ?>
<div class="erp-panel erp-panel-flush">
    <div class="erp-panel-header" style="flex-wrap:wrap; gap:10px;">
        <h2><?= e($selectedSched['subject_code']) ?> · <?= e($selectedSched['subject_name']) ?></h2>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <span class="erp-badge erp-badge-role">Max: <?= (int)$selectedSched['max_marks'] ?></span>
            <span class="erp-badge erp-badge-warning">Pass: <?= (int)$selectedSched['pass_marks'] ?></span>
            <span class="erp-badge erp-badge-muted"><?= count($students) ?> Students</span>
        </div>
    </div>
    <form method="POST" action="<?= site_url('examination/marks?exam_id=' . (int)$examId . '&subject_id=' . (int)$subjectId) ?>" style="padding:18px;" data-unsaved-guard>
        <?= csrf_field() ?>
        <div class="erp-table-wrap">
            <table class="erp-table">
                <thead><tr><th>Roll / Admission</th><th>Student</th><th>Marks (0–<?= (int)$selectedSched['max_marks'] ?>)</th><th>Absent</th><th>Current Grade</th><th>Remarks</th></tr></thead>
                <tbody>
                <?php if ($students): foreach ($students as $st): $ex = $existingResults[(int)$st['id']] ?? null; $isAb = !empty($ex['is_absent']); ?>
                    <tr>
                        <td class="num" style="text-align:left;"><?= e($st['roll_no'] ?: $st['admission_no']) ?></td>
                        <td class="erp-cell-primary"><?= e($st['fullname']) ?></td>
                        <td>
                            <input type="number" step="0.5" min="0" max="<?= (int)$selectedSched['max_marks'] ?>"
                                   name="marks[<?= (int)$st['id'] ?>]"
                                   value="<?= e($ex ? (string)$ex['marks_obtained'] : '0') ?>"
                                   <?= $isAb ? 'readonly' : '' ?>
                                   data-marks-input="<?= (int)$st['id'] ?>"
                                   style="max-width:110px;">
                        </td>
                        <td>
                            <label style="display:inline-flex; align-items:center; gap:6px; margin:0; cursor:pointer;">
                                <input type="checkbox" name="absent[<?= (int)$st['id'] ?>]" value="1" <?= $isAb ? 'checked' : '' ?>
                                       onchange="var inp=document.querySelector('[data-marks-input=&quot;<?= (int)$st['id'] ?>&quot;]'); if(inp){ inp.readOnly=this.checked; if(this.checked){ inp.value='0'; } }">
                                <span>AB</span>
                            </label>
                        </td>
                        <td>
                            <?php if ($ex): ?>
                                <?php $bCls = $ex['result_status'] === 'Pass' ? 'erp-badge-active' : ($ex['result_status'] === 'Absent' ? 'erp-badge-warning' : 'erp-badge-inactive'); ?>
                                <span class="erp-badge <?= $bCls ?>"><?= e($ex['grade'] . ' (' . $ex['result_status'] . ')') ?></span>
                            <?php else: ?>
                                <span class="erp-badge erp-badge-muted">Pending</span>
                            <?php endif; ?>
                        </td>
                        <td><input type="text" name="remarks[<?= (int)$st['id'] ?>]" value="<?= e($ex['remarks'] ?? '') ?>" placeholder="Optional note"></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="6"><div class="erp-empty-state"><strong>No active students in this cohort</strong></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($students): ?><div class="erp-form-actions"><button type="submit" class="erp-btn">Save Marks &amp; Compute Grades</button></div><?php endif; ?>
    </form>
</div>
<?php else: ?>
<div class="erp-panel"><div class="erp-empty-state"><strong>Select an exam with at least one scheduled subject</strong></div></div>
<?php endif; ?>
<?= $this->endSection() ?>
