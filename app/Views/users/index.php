<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<?php $pageActions = '<a href="' . site_url('users/add') . '" class="erp-btn">' . erpIcon('user-plus', 15) . '<span>Add User</span></a>'; ?>

<section class="erp-stats" aria-label="User statistics">
    <div class="erp-stat-card">
        <div class="erp-stat-top"><span class="erp-stat-label">Total Staff Users</span><span class="erp-stat-icon"><?= erpIcon('users', 15) ?></span></div>
        <div class="erp-stat-number"><?= $totalUsers ?></div>
        <div class="erp-stat-note"><?= $activeUsers ?> active</div>
    </div>
</section>

<div class="erp-panel erp-panel-flush">
    <div class="erp-panel-header">
        <h2>ERP Users</h2>
        <a href="<?= site_url('users/add') ?>" class="erp-btn erp-btn-sm">Add User</a>
    </div>
    <div class="erp-toolbar">
        <form method="GET" action="<?= site_url('users') ?>" class="erp-filter-bar">
            <div class="erp-search-input-wrap">
                <?= erpIcon('search', 15) ?>
                <input type="text" name="search" placeholder="Search name or email..." value="<?= e($search) ?>">
            </div>
            <select name="role_id">
                <option value="">All Roles</option>
                <?php foreach ($roles as $r): ?>
                    <option value="<?= (int)$r['id'] ?>" <?= (string)$roleFilter === (string)$r['id'] ? 'selected' : '' ?>><?= e($r['role_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status">
                <option value="">All Status</option>
                <option value="1" <?= $statusFilter === '1' ? 'selected' : '' ?>>Active</option>
                <option value="0" <?= $statusFilter === '0' ? 'selected' : '' ?>>Inactive</option>
            </select>
            <button type="submit" class="erp-btn erp-btn-secondary">Filter</button>
        </form>
    </div>

    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($users): foreach ($users as $u): ?>
                <tr>
                    <td class="erp-cell-primary"><a href="<?= site_url('users/view/' . (int)$u['id']) ?>" style="color:var(--brand);text-decoration:none;"><?= e($u['name']) ?></a></td>
                    <td><?= e($u['email']) ?></td>
                    <td><span class="erp-badge erp-badge-role"><?= e($u['role_name'] ?? 'No Role') ?></span></td>
                    <td><span class="erp-badge <?= (int)$u['status'] === 1 ? 'erp-badge-active' : 'erp-badge-inactive' ?>"><?= (int)$u['status'] === 1 ? 'Active' : 'Inactive' ?></span></td>
                    <td>
                        <div class="erp-actions">
                            <a href="<?= site_url('users/view/' . (int)$u['id']) ?>" class="erp-btn erp-btn-info erp-btn-sm">View</a>
                            <a href="<?= site_url('users/edit/' . (int)$u['id']) ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Edit</a>
                            <form method="POST" action="<?= site_url('users/toggle-status') ?>" style="margin:0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                <button type="submit" class="erp-btn erp-btn-secondary erp-btn-sm"><?= (int)$u['status'] === 1 ? 'Deactivate' : 'Activate' ?></button>
                            </form>
                            <form method="POST" action="<?= site_url('users/delete') ?>" data-confirm="Delete user '<?= e($u['name']) ?>'?" style="margin:0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                <button type="submit" class="erp-btn erp-btn-danger erp-btn-sm">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="5"><div class="erp-empty-state"><strong>No users found</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
