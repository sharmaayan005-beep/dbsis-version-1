<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel erp-form-card">
    <div class="erp-panel-header">
        <h2><?= $isEdit ? 'Edit Notice' : 'Publish New Notice' ?></h2>
        <a href="<?= site_url('notices') ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Back to Notice Board</a>
    </div>
    <?php if ($error): ?><div class="erp-alert erp-alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="POST" action="<?= $isEdit ? site_url('notices/manage/' . (int)$id) : site_url('notices/manage') ?>" data-dirty-guard="true">
        <?= csrf_field() ?>
        <div class="erp-form-grid">
            <div class="erp-field erp-field-full"><label>Title *</label><input type="text" name="title" value="<?= e($form['title']) ?>" required></div>
            <div class="erp-field erp-field-full"><label>Content *</label><textarea name="content" rows="5" required><?= e($form['content']) ?></textarea></div>
            <div class="erp-field">
                <label>Category</label>
                <select name="category">
                    <?php foreach (['General', 'Academic', 'Examination', 'Finance', 'Library', 'Event', 'Urgent'] as $c): ?>
                        <option value="<?= $c ?>" <?= $form['category'] === $c ? 'selected' : '' ?>><?= $c ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field">
                <label>Priority</label>
                <select name="priority">
                    <?php foreach (['Normal', 'High', 'Urgent'] as $p): ?>
                        <option value="<?= $p ?>" <?= $form['priority'] === $p ? 'selected' : '' ?>><?= $p ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field">
                <label>Target Audience</label>
                <select name="target_audience">
                    <?php foreach (['All', 'Students', 'Faculty', 'Accountant', 'Department'] as $a): ?>
                        <option value="<?= $a ?>" <?= $form['target_audience'] === $a ? 'selected' : '' ?>><?= $a ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field">
                <label>Target Department (if Audience = Department)</label>
                <select name="department_id">
                    <option value="">-- Any --</option>
                    <?php foreach ($departments as $d): ?>
                        <option value="<?= (int)$d['id'] ?>" <?= (string)$form['department_id'] === (string)$d['id'] ? 'selected' : '' ?>><?= e($d['departmentname']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field"><label>Publish Date *</label><input type="date" name="publish_date" value="<?= e($form['publish_date']) ?>" required></div>
            <div class="erp-field"><label>Expiry Date</label><input type="date" name="expiry_date" value="<?= e($form['expiry_date']) ?>"></div>
            <div class="erp-field">
                <label>Status</label>
                <select name="status">
                    <?php foreach (['Published', 'Draft', 'Archived'] as $st): ?>
                        <option value="<?= $st ?>" <?= $form['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field" style="align-self:end;"><label style="display:flex; gap:8px; align-items:center;"><input type="checkbox" name="is_pinned" value="1" <?= $form['is_pinned'] === '1' ? 'checked' : '' ?>> Pin to top of board</label></div>
        </div>
        <div class="erp-form-actions">
            <button type="submit" class="erp-btn"><?= $isEdit ? 'Save Notice' : 'Publish Notice' ?></button>
            <a href="<?= site_url('notices') ?>" class="erp-btn erp-btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
