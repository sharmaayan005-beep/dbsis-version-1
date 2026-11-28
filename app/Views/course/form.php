<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel erp-form-card" style="max-width:740px;">
    <?php if (!empty($error)): ?><div class="erp-alert erp-alert-error"><span><?= e($error) ?></span></div><?php endif; ?>
    <form method="POST" action="<?= $isEdit ? site_url('course/edit/' . (int)$form['id']) : site_url('course/add') ?>" data-unsaved-guard>
        <?= csrf_field() ?>
        <div class="erp-form-grid">
            <div class="erp-form-field">
                <label for="c_name">Course Name <span class="erp-required">*</span></label>
                <input id="c_name" type="text" name="coursename" value="<?= e($form['coursename'] ?? '') ?>" required>
            </div>
            <div class="erp-form-field">
                <label for="c_code">Course Code</label>
                <input id="c_code" type="text" name="course_code" value="<?= e($form['course_code'] ?? '') ?>" placeholder="Auto if blank">
            </div>
        </div>
        <div class="erp-form-grid">
            <div class="erp-form-field">
                <label for="c_dept">Department <span class="erp-required">*</span></label>
                <select id="c_dept" name="departmentid" required>
                    <option value="">-- Select Department --</option>
                    <?php foreach ($departments as $d): ?>
                        <option value="<?= (int)$d['id'] ?>" <?= (string)($form['departmentid'] ?? '') === (string)$d['id'] ? 'selected' : '' ?>><?= e($d['departmentname']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-form-field">
                <label for="c_dur">Duration</label>
                <input id="c_dur" type="text" name="duration" value="<?= e($form['duration'] ?? '') ?>" placeholder="e.g. 3 Years">
            </div>
        </div>
        <div class="erp-form-grid">
            <div class="erp-form-field">
                <label for="c_sems">Total Semesters <span class="erp-required">*</span></label>
                <input id="c_sems" type="number" name="total_semesters" min="1" max="12" value="<?= e($form['total_semesters'] ?? 6) ?>" required>
            </div>
            <div class="erp-form-field">
                <label for="c_fee">Total Program Fee (INR) <span class="erp-required">*</span></label>
                <input id="c_fee" type="number" step="0.01" min="0" name="fee" value="<?= e($form['fee'] ?? '0.00') ?>" required>
            </div>
        </div>
        <div class="erp-form-field" style="max-width:260px;">
            <label for="c_status">Status</label>
            <select id="c_status" name="status">
                <option value="Active" <?= ($form['status'] ?? 'Active') === 'Active' ? 'selected' : '' ?>>Active</option>
                <option value="Inactive" <?= ($form['status'] ?? 'Active') === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
        <div class="erp-form-actions">
            <button type="submit" class="erp-btn"><?= $isEdit ? 'Save Course' : 'Create Course' ?></button>
            <a href="<?= site_url('course') ?>" class="erp-btn erp-btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
