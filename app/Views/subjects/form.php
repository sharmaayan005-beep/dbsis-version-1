<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel erp-form-card">
    <div class="erp-panel-header">
        <h2><?= $isEdit ? 'Edit Subject' : 'Add Subject' ?></h2>
        <a href="<?= site_url('subjects') ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Back</a>
    </div>
    <?php if ($error): ?><div class="erp-alert erp-alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="POST" action="<?= $isEdit ? site_url('subjects/edit/' . (int)$form['id']) : site_url('subjects/add') ?>" data-dirty-guard="true">
        <?= csrf_field() ?>
        <div class="erp-form-grid">
            <div class="erp-field"><label>Subject Code *</label><input type="text" name="subject_code" value="<?= e($form['subject_code']) ?>" required placeholder="e.g., BCA301"></div>
            <div class="erp-field"><label>Subject Name *</label><input type="text" name="subject_name" value="<?= e($form['subject_name']) ?>" required></div>
            <div class="erp-field">
                <label>Course *</label>
                <select name="course_id" required>
                    <option value="">-- Select Course --</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= (string)$form['course_id'] === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['coursename']) ?> (<?= (int)$c['total_semesters'] ?> Sems)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field"><label>Semester *</label><input type="number" name="semester" min="1" max="12" value="<?= (int)$form['semester'] ?>" required></div>
            <div class="erp-field"><label>Credits *</label><input type="number" name="credits" step="0.5" min="0.5" max="20" value="<?= e($form['credits']) ?>" required></div>
            <div class="erp-field">
                <label>Type</label>
                <select name="subject_type">
                    <?php foreach (['Theory', 'Practical', 'Elective'] as $t): ?>
                        <option value="<?= $t ?>" <?= $form['subject_type'] === $t ? 'selected' : '' ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field">
                <label>Assigned Faculty</label>
                <select name="faculty_id">
                    <option value="">— Unassigned —</option>
                    <?php foreach ($facultyList as $f): ?>
                        <option value="<?= (int)$f['id'] ?>" <?= (string)$form['faculty_id'] === (string)$f['id'] ? 'selected' : '' ?>><?= e($f['fullname']) ?> (<?= e($f['employee_code'] ?? '#' . $f['id']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field"><label>Max Marks *</label><input type="number" name="max_marks" min="1" value="<?= (int)$form['max_marks'] ?>" required></div>
            <div class="erp-field"><label>Pass Marks *</label><input type="number" name="pass_marks" min="0" value="<?= (int)$form['pass_marks'] ?>" required></div>
            <div class="erp-field">
                <label>Status</label>
                <select name="status">
                    <option value="Active" <?= $form['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                    <option value="Inactive" <?= $form['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
        </div>
        <div class="erp-form-actions">
            <button type="submit" class="erp-btn"><?= $isEdit ? 'Save Changes' : 'Create Subject' ?></button>
            <a href="<?= site_url('subjects') ?>" class="erp-btn erp-btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
