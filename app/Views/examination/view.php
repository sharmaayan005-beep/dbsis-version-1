<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel" style="margin-bottom:16px;">
    <div class="erp-detail-grid">
        <div class="erp-detail-item"><small>Course</small><strong><?= e($exam['coursename']) ?> (Sem <?= (int)$exam['semester'] ?>)</strong></div>
        <div class="erp-detail-item"><small>Window</small><strong><?= e($exam['start_date']) ?> to <?= e($exam['end_date']) ?></strong></div>
        <div class="erp-detail-item"><small>Academic Year</small><strong><?= e($exam['academic_year']) ?></strong></div>
        <div class="erp-detail-item"><small>Status</small><strong><?= e($exam['status']) ?></strong></div>
    </div>
</div>

<?php if ($error): ?><div class="erp-alert erp-alert-error" style="margin-bottom:16px;"><?= e($error) ?></div><?php endif; ?>

<div class="erp-panel erp-panel-flush" style="margin-bottom:16px;">
    <div class="erp-panel-header"><h2>Date-Sheet Schedules (<?= count($schedules) ?>)</h2></div>
    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Date &amp; Time</th><th>Subject</th><th>Room</th><th class="num">Max / Pass</th><th class="num">Graded</th><?php if ($canManage): ?><th>Actions</th><?php endif; ?></tr></thead>
            <tbody>
            <?php if ($schedules): foreach ($schedules as $sc): ?>
                <tr>
                    <td><?= e($sc['exam_date']) ?> · <?= e(substr($sc['start_time'], 0, 5)) ?>–<?= e(substr($sc['end_time'], 0, 5)) ?></td>
                    <td class="erp-cell-primary"><?= e($sc['subject_code']) ?> · <?= e($sc['subject_name']) ?></td>
                    <td><?= e($sc['room_no'] ?: 'TBA') ?></td>
                    <td class="num"><?= (int)$sc['max_marks'] ?> / <?= (int)$sc['pass_marks'] ?></td>
                    <td class="num"><?= (int)$sc['graded_count'] ?></td>
                    <?php if ($canManage): ?>
                        <td>
                            <div class="erp-actions">
                                <a href="<?= site_url('examination/marks?exam_id=' . (int)$exam['id'] . '&subject_id=' . (int)$sc['subject_id']) ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Marks</a>
                                <form method="POST" action="<?= site_url('examination/view/' . (int)$exam['id']) ?>" data-confirm="Remove this subject from schedule?" style="margin:0;">
                                    <?= csrf_field() ?><input type="hidden" name="action" value="remove_schedule"><input type="hidden" name="schedule_id" value="<?= (int)$sc['id'] ?>">
                                    <button type="submit" class="erp-btn erp-btn-danger erp-btn-sm">Remove</button>
                                </form>
                            </div>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="<?= $canManage ? 6 : 5 ?>"><div class="erp-empty-state"><strong>No subjects scheduled yet</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($canManage): ?>
<div class="erp-panel">
    <div class="erp-panel-header"><h2>Add Subject to Date-Sheet</h2></div>
    <form method="POST" action="<?= site_url('examination/view/' . (int)$exam['id']) ?>" class="erp-form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_schedule">
        <div class="erp-field">
            <label>Subject *</label>
            <select name="subject_id" required>
                <option value="">-- Select Subject --</option>
                <?php foreach ($availSubjects as $as): ?>
                    <option value="<?= (int)$as['id'] ?>"><?= e($as['subject_code'] . ' — ' . $as['subject_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="erp-field"><label>Exam Date *</label><input type="date" name="exam_date" value="<?= e($exam['start_date']) ?>" min="<?= e($exam['start_date']) ?>" max="<?= e($exam['end_date']) ?>" required></div>
        <div class="erp-field"><label>Start Time *</label><input type="time" name="start_time" value="10:00" required></div>
        <div class="erp-field"><label>End Time *</label><input type="time" name="end_time" value="13:00" required></div>
        <div class="erp-field"><label>Room No</label><input type="text" name="room_no" placeholder="e.g., Exam Hall A"></div>
        <div class="erp-field"><label>Max Marks *</label><input type="number" name="max_marks" value="100" min="1" required></div>
        <div class="erp-field"><label>Pass Marks *</label><input type="number" name="pass_marks" value="40" min="0" required></div>
        <div class="erp-field" style="align-self:end;"><button type="submit" class="erp-btn">Add Paper</button></div>
    </form>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
