<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel" style="margin-bottom:16px;">
    <div class="erp-panel-header">
        <h2>User Account Profile</h2>
        <div style="display:flex; gap:8px;">
            <a href="<?= site_url('users/edit/' . (int)$user['id']) ?>" class="erp-btn erp-btn-sm">Edit</a>
            <a href="<?= site_url('users') ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Back</a>
        </div>
    </div>
    <div class="erp-detail-grid">
        <div class="erp-detail-item"><small>Name</small><strong><?= e($user['name']) ?></strong></div>
        <div class="erp-detail-item"><small>Email</small><strong><?= e($user['email']) ?></strong></div>
        <div class="erp-detail-item"><small>Assigned Role</small><strong><?= e($user['role_name'] ?? 'None') ?></strong></div>
        <div class="erp-detail-item"><small>Status</small><strong><?= (int)$user['status'] === 1 ? 'Active' : 'Inactive' ?></strong></div>
    </div>
</div>
<div class="erp-panel">
    <div class="erp-panel-header"><h2>Granted Permissions (<?= count($perms) ?>)</h2></div>
    <?php if ($perms): ?>
        <div style="display:flex; flex-wrap:wrap; gap:8px;">
            <?php foreach ($perms as $p): ?>
                <span class="erp-badge erp-badge-role"><?= e($p['permission_name']) ?></span>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="erp-empty-state"><strong>No permissions granted to this role</strong></div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
