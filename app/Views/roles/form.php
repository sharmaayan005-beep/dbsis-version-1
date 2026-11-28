<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel erp-form-card" style="max-width:580px;">
    <?php if (!empty($error)): ?><div class="erp-alert erp-alert-error"><span><?= e($error) ?></span></div><?php endif; ?>
    <form method="POST" action="<?= $isEdit ? site_url('roles/edit/' . (int)$form['id']) : site_url('roles/add') ?>" data-unsaved-guard>
        <?= csrf_field() ?>
        <div class="erp-form-field">
            <label for="r_name">Role Name <span class="erp-required">*</span></label>
            <input id="r_name" type="text" name="role_name" value="<?= e($form['role_name'] ?? '') ?>" required>
        </div>
        <div class="erp-form-field">
            <label for="r_desc">Description</label>
            <input id="r_desc" type="text" name="description" value="<?= e($form['description'] ?? '') ?>">
        </div>
        <div class="erp-form-actions">
            <button type="submit" class="erp-btn"><?= $isEdit ? 'Save Role' : 'Create Role' ?></button>
            <a href="<?= site_url('roles') ?>" class="erp-btn erp-btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
