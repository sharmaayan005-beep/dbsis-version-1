<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel erp-panel-flush">
    <div class="erp-toolbar">
        <form method="GET" action="<?= site_url('faculty') ?>" class="erp-filter-bar">
            <div class="erp-search-input-wrap"><?= erpIcon('search', 15) ?><input type="text" name="search" placeholder="Search name, code, email..." value="<?= e($search) ?>"></div>
            <select name="departmentid">
                <option value="">All Departments</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?= (int)$d['id'] ?>" <?= (string)$deptFilter === (string)$d['id'] ? 'selected' : '' ?>><?= e($d['departmentname']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="erp-btn erp-btn-secondary">Filter</button>
        </form>
    </div>
    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Code</th><th>Faculty</th><th>Department</th><th>Designation</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($faculty): foreach ($faculty as $f): ?>
                <tr>
                    <td class="num" style="text-align:left;"><strong><?= e($f['employee_code'] ?? '#' . $f['id']) ?></strong></td>
                    <td>
                        <a href="<?= site_url('faculty/view/' . (int)$f['id']) ?>" class="erp-cell-primary" style="color:var(--brand);text-decoration:none;"><?= e($f['fullname']) ?></a>
                        <?php if ((int)($f['hod_faculty_id'] ?? 0) === (int)$f['id']): ?><span class="erp-badge erp-badge-role" style="margin-left:6px;">HOD</span><?php endif; ?>
                        <span class="erp-cell-sub"><?= e($f['email']) ?></span>
                    </td>
                    <td><?= e($f['departmentname'] ?? '—') ?></td>
                    <td><?= e($f['designation']) ?></td>
                    <td><span class="erp-badge <?= $f['status'] === 'Active' ? 'erp-badge-active' : 'erp-badge-inactive' ?>"><?= e($f['status']) ?></span></td>
                    <td>
                        <div class="erp-actions">
                            <a href="<?= site_url('faculty/view/' . (int)$f['id']) ?>" class="erp-btn erp-btn-info erp-btn-sm">View</a>
                            <?php if (has_permission('faculty.edit')): ?><a href="<?= site_url('faculty/edit/' . (int)$f['id']) ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Edit</a><?php endif; ?>
                            <?php if (has_permission('faculty.delete')): ?>
                                <form method="POST" action="<?= site_url('faculty/delete') ?>" data-confirm="Delete faculty '<?= e($f['fullname']) ?>'?" style="margin:0;">
                                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
                                    <button type="submit" class="erp-btn erp-btn-danger erp-btn-sm">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="6"><div class="erp-empty-state"><strong>No faculty registered</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
