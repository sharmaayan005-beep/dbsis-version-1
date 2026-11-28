<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel erp-panel-flush">
    <div class="erp-toolbar">
        <form method="GET" action="<?= site_url('department') ?>" class="erp-filter-bar">
            <div class="erp-search-input-wrap">
                <?= erpIcon('search', 15) ?>
                <input type="text" name="search" placeholder="Search department name, code, location..." value="<?= e($search) ?>">
            </div>
            <select name="status">
                <option value="">All Status</option>
                <option value="Active" <?= $statusFilter === 'Active' ? 'selected' : '' ?>>Active</option>
                <option value="Inactive" <?= $statusFilter === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
            <button type="submit" class="erp-btn erp-btn-secondary">Filter</button>
        </form>
    </div>

    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Code</th><th>Department</th><th>HOD</th><th class="num">Courses</th><th class="num">Faculty</th><th class="num">Students</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($departments): foreach ($departments as $d): ?>
                <tr>
                    <td class="num" style="text-align:left;"><strong><?= e($d['department_code'] ?? '#' . $d['id']) ?></strong></td>
                    <td>
                        <a href="<?= site_url('department/view/' . (int)$d['id']) ?>" class="erp-cell-primary" style="color:var(--brand);text-decoration:none;"><?= e($d['departmentname']) ?></a>
                        <?php if (!empty($d['location'])): ?><span class="erp-cell-sub"><?= e($d['location']) ?></span><?php endif; ?>
                    </td>
                    <td><?= e($d['hod_name'] ?? '—') ?></td>
                    <td class="num"><?= (int)$d['course_count'] ?></td>
                    <td class="num"><?= (int)$d['faculty_count'] ?></td>
                    <td class="num"><?= (int)$d['student_count'] ?></td>
                    <td><span class="erp-badge <?= $d['status'] === 'Active' ? 'erp-badge-active' : 'erp-badge-inactive' ?>"><?= e($d['status']) ?></span></td>
                    <td>
                        <div class="erp-actions">
                            <a href="<?= site_url('department/view/' . (int)$d['id']) ?>" class="erp-btn erp-btn-info erp-btn-sm">View</a>
                            <?php if (has_permission('department.edit')): ?>
                                <a href="<?= site_url('department/edit/' . (int)$d['id']) ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Edit</a>
                            <?php endif; ?>
                            <?php if (has_permission('department.delete')): ?>
                                <form method="POST" action="<?= site_url('department/delete') ?>" data-confirm="Delete department '<?= e($d['departmentname']) ?>'?" style="margin:0;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                                    <button type="submit" class="erp-btn erp-btn-danger erp-btn-sm">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="8"><div class="erp-empty-state"><strong>No departments found</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
