<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel erp-form-card">
    <div class="erp-panel-header">
        <h2><?= $isEdit ? 'Edit Examination' : 'Create Examination' ?></h2>
        <a href="<?= site_url('examination') ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Back</a>
    </div>
    <?php if ($error): ?><div class="erp-alert erp-alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="POST" action="<?= $isEdit ? site_url('examination/edit/' . (int)$form['id']) : site_url('examination/add') ?>" data-dirty-guard="true">
        <?= csrf_field() ?>
        <div class="erp-form-grid">
            <div class="erp-field"><label>Exam Name *</label><input type="text" name="exam_name" value="<?= e($form['exam_name']) ?>" required></div>
            <div class="erp-field">
                <label>Exam Type *</label>
                <select name="exam_type">
                    <?php foreach (['Internal', 'Midterm', 'Final', 'Practical'] as $et): ?>
                        <option value="<?= $et ?>" <?= $form['exam_type'] === $et ? 'selected' : '' ?>><?= $et ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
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
            <div class="erp-field"><label>Academic Year *</label><input type="text" name="academic_year" value="<?= e($form['academic_year']) ?>" required></div>
            <div class="erp-field">
                <label>Status</label>
                <select name="status">
                    <?php foreach (['Scheduled', 'Ongoing', 'Completed', 'Published'] as $st): ?>
                        <option value="<?= $st ?>" <?= $form['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field"><label>Start Date *</label><input type="date" name="start_date" value="<?= e($form['start_date']) ?>" required></div>
            <div class="erp-field"><label>End Date *</label><input type="date" name="end_date" value="<?= e($form['end_date']) ?>" required></div>
        </div>
        <div class="erp-form-actions">
            <button type="submit" class="erp-btn"><?= $isEdit ? 'Save Exam' : 'Create Exam' ?></button>
            <a href="<?= site_url('examination') ?>" class="erp-btn erp-btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
