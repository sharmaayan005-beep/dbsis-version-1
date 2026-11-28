<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel erp-form-card" style="max-width:720px;">
    <?php if (!empty($error)): ?><div class="erp-alert erp-alert-error"><span><?= e($error) ?></span></div><?php endif; ?>
    <form method="POST" action="<?= $isEdit ? site_url('department/edit/' . (int)$form['id']) : site_url('department/add') ?>" data-unsaved-guard>
        <?= csrf_field() ?>
        <div class="erp-form-grid">
            <div class="erp-form-field">
                <label for="d_name">Department Name <span class="erp-required">*</span></label>
                <input id="d_name" type="text" name="departmentname" value="<?= e($form['departmentname'] ?? '') ?>" required>
            </div>
            <div class="erp-form-field">
                <label for="d_code">Department Code</label>
                <input id="d_code" type="text" name="department_code" value="<?= e($form['department_code'] ?? '') ?>" placeholder="Auto if blank">
            </div>
        </div>
        <div class="erp-form-grid">
            <div class="erp-form-field">
                <label for="d_loc">Location / Block</label>
                <input id="d_loc" type="text" name="location" value="<?= e($form['location'] ?? '') ?>">
            </div>
            <div class="erp-form-field">
                <label for="d_status">Status</label>
                <select id="d_status" name="status">
                    <option value="Active" <?= ($form['status'] ?? 'Active') === 'Active' ? 'selected' : '' ?>>Active</option>
                    <option value="Inactive" <?= ($form['status'] ?? 'Active') === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
        </div>
        <?php if ($isEdit && $facultyList): ?>
        <div class="erp-form-field">
            <label for="d_hod">Head of Department (HOD)</label>
            <select id="d_hod" name="hod_faculty_id">
                <option value="">-- No HOD Assigned --</option>
                <?php foreach ($facultyList as $f): ?>
                    <option value="<?= (int)$f['id'] ?>" <?= (string)($form['hod_faculty_id'] ?? '') === (string)$f['id'] ? 'selected' : '' ?>><?= e($f['fullname']) ?> (<?= e($f['designation']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <div class="erp-form-field">
            <label for="d_desc">Description</label>
            <textarea id="d_desc" name="description" rows="2"><?= e($form['description'] ?? '') ?></textarea>
        </div>
        <div class="erp-form-actions">
            <button type="submit" class="erp-btn"><?= $isEdit ? 'Save Department' : 'Create Department' ?></button>
            <a href="<?= site_url('department') ?>" class="erp-btn erp-btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
