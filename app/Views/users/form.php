<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel erp-form-card" style="max-width:680px;">
    <?php if (!empty($error)): ?>
        <div class="erp-alert erp-alert-error" role="alert"><?= erpIcon('alert-circle', 16) ?><span><?= e($error) ?></span></div>
    <?php endif; ?>
    <form method="POST" action="<?= $isEdit ? site_url('users/edit/' . (int)$form['id']) : site_url('users/add') ?>" data-unsaved-guard>
        <?= csrf_field() ?>
        <div class="erp-form-grid">
            <div class="erp-form-field">
                <label for="u_name">Full Name <span class="erp-required">*</span></label>
                <input id="u_name" type="text" name="name" value="<?= e($form['name'] ?? '') ?>" required>
            </div>
            <div class="erp-form-field">
                <label for="u_email">Email Address <span class="erp-required">*</span></label>
                <input id="u_email" type="email" name="email" value="<?= e($form['email'] ?? '') ?>" required>
            </div>
        </div>
        <div class="erp-form-grid">
            <div class="erp-form-field">
                <label for="u_role">Role</label>
                <select id="u_role" name="role_id">
                    <option value="">-- No Role --</option>
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= (int)$r['id'] ?>" <?= (string)($form['role_id'] ?? '') === (string)$r['id'] ? 'selected' : '' ?>><?= e($r['role_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-form-field">
                <label for="u_status">Status</label>
                <select id="u_status" name="status">
                    <option value="1" <?= (string)($form['status'] ?? '1') === '1' ? 'selected' : '' ?>>Active</option>
                    <option value="0" <?= (string)($form['status'] ?? '1') === '0' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
        </div>
        <div class="erp-form-field">
            <label for="u_pw"><?= $isEdit ? 'New Password (optional)' : 'Password *' ?></label>
            <input id="u_pw" type="password" name="password" minlength="6" <?= $isEdit ? '' : 'required' ?> placeholder="<?= $isEdit ? 'Leave blank to keep existing' : 'Min 6 characters' ?>">
        </div>
        <div class="erp-form-actions">
            <button type="submit" class="erp-btn"><?= $isEdit ? 'Save Changes' : 'Create User' ?></button>
            <a href="<?= site_url('users') ?>" class="erp-btn erp-btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
