<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel erp-form-card">
    <div class="erp-panel-header">
        <h2><?= $isEdit ? 'Edit Class Slot' : 'Add Class Slot' ?></h2>
        <a href="<?= site_url('timetable') ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Back</a>
    </div>
    <?php if ($error): ?><div class="erp-alert erp-alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="POST" action="<?= $isEdit ? site_url('timetable/edit/' . (int)$form['id']) : site_url('timetable/add') ?>" data-dirty-guard="true">
        <?= csrf_field() ?>
        <div class="erp-form-grid">
            <div class="erp-field">
                <label>Course *</label>
                <select name="course_id" required>
                    <option value="">-- Select Course --</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= (string)$form['course_id'] === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['coursename']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field"><label>Semester *</label><input type="number" name="semester" min="1" max="12" value="<?= (int)$form['semester'] ?>" required></div>
            <div class="erp-field">
                <label>Subject *</label>
                <select name="subject_id" required>
                    <option value="">-- Select Subject --</option>
                    <?php foreach ($subjects as $s): ?>
                        <option value="<?= (int)$s['id'] ?>" <?= (string)$form['subject_id'] === (string)$s['id'] ? 'selected' : '' ?>><?= e($s['subject_code'] . ' — ' . $s['subject_name'] . ' (Sem ' . (int)$s['semester'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field">
                <label>Faculty</label>
                <select name="faculty_id">
                    <option value="">— TBA —</option>
                    <?php foreach ($facultyList as $f): ?>
                        <option value="<?= (int)$f['id'] ?>" <?= (string)$form['faculty_id'] === (string)$f['id'] ? 'selected' : '' ?>><?= e($f['fullname']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field">
                <label>Day of Week *</label>
                <select name="day_of_week" required>
                    <?php foreach ($days as $d): ?>
                        <option value="<?= e($d) ?>" <?= $form['day_of_week'] === $d ? 'selected' : '' ?>><?= e($d) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field"><label>Room No</label><input type="text" name="room_no" value="<?= e($form['room_no'] ?? '') ?>" placeholder="e.g., CS-204"></div>
            <div class="erp-field"><label>Start Time *</label><input type="time" name="start_time" value="<?= e(substr((string)$form['start_time'], 0, 5)) ?>" required></div>
            <div class="erp-field"><label>End Time *</label><input type="time" name="end_time" value="<?= e(substr((string)$form['end_time'], 0, 5)) ?>" required></div>
            <div class="erp-field">
                <label>Status</label>
                <select name="status">
                    <option value="Active" <?= $form['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                    <option value="Inactive" <?= $form['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
        </div>
        <div class="erp-form-actions">
            <button type="submit" class="erp-btn"><?= $isEdit ? 'Save Slot' : 'Schedule Slot' ?></button>
            <a href="<?= site_url('timetable') ?>" class="erp-btn erp-btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
