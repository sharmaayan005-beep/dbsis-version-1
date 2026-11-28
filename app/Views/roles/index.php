<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel erp-panel-flush">
    <div class="erp-panel-header">
        <h2>Configured Roles (<?= count($roles) ?>)</h2>
        <a href="<?= site_url('roles/add') ?>" class="erp-btn erp-btn-sm">Add Role</a>
    </div>
    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Role</th><th>Description</th><th class="num">Permissions</th><th class="num">Users</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($roles as $r): ?>
                <tr>
                    <td class="erp-cell-primary"><?= e($r['role_name']) ?></td>
                    <td><?= e($r['description'] ?? '—') ?></td>
                    <td class="num"><?= (int)$r['perm_count'] ?></td>
                    <td class="num"><?= (int)$r['user_count'] ?></td>
                    <td>
                        <div class="erp-actions">
                            <a href="<?= site_url('roles/permissions/' . (int)$r['id']) ?>" class="erp-btn erp-btn-sm">Permissions</a>
                            <a href="<?= site_url('roles/edit/' . (int)$r['id']) ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Edit</a>
                            <form method="POST" action="<?= site_url('roles/delete') ?>" data-confirm="Delete role '<?= e($r['role_name']) ?>'?" style="margin:0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <button type="submit" class="erp-btn erp-btn-danger erp-btn-sm">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
