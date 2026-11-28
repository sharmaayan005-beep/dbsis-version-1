<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel" style="max-width:860px;">
    <div class="erp-panel-header">
        <h2>Role Permissions · <?= e($role['role_name']) ?></h2>
        <a href="<?= site_url('roles') ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Back to Roles</a>
    </div>
    <form method="POST" action="<?= site_url('roles/permissions/' . (int)$role['id']) ?>">
        <?= csrf_field() ?>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:10px; margin-bottom:18px;">
            <?php foreach ($allPerms as $p): ?>
                <label style="display:flex; gap:8px; align-items:flex-start; padding:10px; border:1px solid var(--border); border-radius:8px; cursor:pointer;">
                    <input type="checkbox" name="permissions[]" value="<?= (int)$p['id'] ?>" <?= isset($assignedIds[(int)$p['id']]) ? 'checked' : '' ?>>
                    <span>
                        <strong style="display:block; font-size:13px;"><?= e($p['permission_name']) ?></strong>
                        <small style="color:var(--text-muted); font-size:12px;"><?= e($p['description'] ?? '') ?></small>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>
        <div class="erp-form-actions">
            <button type="submit" class="erp-btn">Save Permissions</button>
            <a href="<?= site_url('roles') ?>" class="erp-btn erp-btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
