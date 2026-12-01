<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel" style="margin-bottom:16px;">
    <div class="erp-panel-header">
        <h2>Select Class Session</h2>
        <a href="<?= site_url('attendance') ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Back to Register</a>
    </div>
    <form method="GET" action="<?= site_url('attendance/mark') ?>" class="erp-form-grid">
        <div class="erp-field"><label for="att_date">Date *</label><input id="att_date" type="date" name="attendance_date" value="<?= e($attendanceDate) ?>" required></div>
        <div class="erp-field">
            <label for="att_course">Course *</label>
            <select id="att_course" name="course_id" required>
                <option value="">-- Select Course --</option>
                <?php foreach ($courses as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (int)$courseId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['coursename']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="erp-field"><label for="att_sem">Semester *</label><input id="att_sem" type="number" name="semester" min="1" max="12" value="<?= (int)$semester ?>" required></div>
        <div class="erp-field">
            <label for="att_sub">Subject *</label>
            <select id="att_sub" name="subject_id" required>
                <option value="">-- Select Subject --</option>
                <?php foreach ($subjects as $s): ?>
                    <option value="<?= (int)$s['id'] ?>" <?= (int)$subjectId === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['subject_code'] . ' — ' . $s['subject_name'] . ' (Sem ' . (int)$s['semester'] . ')') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="erp-field" style="align-self:end;"><button type="submit" class="erp-btn erp-btn-secondary">Load Roster</button></div>
    </form>
</div>

<?php if ($error): ?><div class="erp-alert erp-alert-error" role="alert"><?= erpIcon('alert-circle', 16) ?><span><?= e($error) ?></span></div><?php endif; ?>

<?php if ($selectedSubjectRow): ?>
<div class="erp-panel erp-panel-flush">
    <div class="erp-panel-header">
        <h2><?= e($selectedSubjectRow['subject_code'] . ' — ' . $selectedSubjectRow['subject_name']) ?> (<?= count($students) ?> Students)</h2>
    </div>
    <form id="attendanceMarkForm" method="POST" action="<?= site_url('attendance/mark') ?>" style="padding:18px;" data-unsaved-guard>
        <?= csrf_field() ?>
        <input type="hidden" name="attendance_date" value="<?= e($attendanceDate) ?>">
        <input type="hidden" name="course_id" value="<?= (int)$courseId ?>">
        <input type="hidden" name="semester" value="<?= (int)$semester ?>">
        <input type="hidden" name="subject_id" value="<?= (int)$subjectId ?>">

        <div class="erp-form-grid" style="margin-bottom:16px;">
            <div class="erp-field">
                <label for="att_fac">Faculty Conducting Session</label>
                <select id="att_fac" name="faculty_id">
                    <option value="">-- Unspecified --</option>
                    <?php foreach ($facultyList as $f): ?>
                        <option value="<?= (int)$f['id'] ?>" <?= (int)$facultyId === (int)$f['id'] ? 'selected' : '' ?>><?= e($f['fullname']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field"><label for="att_topic">Topic Covered</label><input id="att_topic" type="text" name="topic" value="<?= e($topic) ?>" placeholder="e.g., Unit 2: Relational Algebra"></div>
        </div>

        <?php if ($students): ?>
        <div class="erp-bulk-bar">
            <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                <button type="button" class="erp-btn erp-btn-success erp-btn-sm" data-att-mark-all="Present"><?= erpIcon('check-square', 14) ?><span>Mark All Present</span></button>
                <button type="button" class="erp-btn erp-btn-danger erp-btn-sm" data-att-mark-all="Absent"><?= erpIcon('x', 14) ?><span>Mark All Absent</span></button>
            </div>
            <div class="erp-bulk-counters">
                <span class="erp-badge erp-badge-active">Present: <strong id="attCountPresent">0</strong></span>
                <span class="erp-badge erp-badge-inactive">Absent: <strong id="attCountAbsent">0</strong></span>
                <span class="erp-badge erp-badge-warning">Late: <strong id="attCountLate">0</strong></span>
                <span class="erp-badge erp-badge-role">Excused: <strong id="attCountExcused">0</strong></span>
            </div>
        </div>
        <?php endif; ?>

        <div class="erp-table-wrap">
            <table class="erp-table">
                <thead><tr><th>Roll / Admission</th><th>Student</th><th>Status</th><th>Remarks</th></tr></thead>
                <tbody>
                <?php if ($students): foreach ($students as $st): $ex = $existingRecords[(int)$st['id']] ?? null; $cur = $ex['status'] ?? 'Present'; ?>
                    <tr>
                        <td class="num" style="text-align:left;"><?= e($st['roll_no'] ?: $st['admission_no']) ?></td>
                        <td class="erp-cell-primary"><?= e($st['fullname']) ?></td>
                        <td>
                            <select name="status[<?= (int)$st['id'] ?>]" data-att-status>
                                <?php foreach (['Present', 'Absent', 'Late', 'Excused'] as $opt): ?>
                                    <option value="<?= $opt ?>" <?= $cur === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input type="text" name="remarks[<?= (int)$st['id'] ?>]" value="<?= e($ex['remarks'] ?? '') ?>" placeholder="Optional remarks"></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="4"><div class="erp-empty-state"><strong>No active students in this course &amp; semester</strong></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($students): ?>
            <div class="erp-form-actions"><button type="submit" class="erp-btn">Save Attendance</button></div>
        <?php endif; ?>
    </form>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
