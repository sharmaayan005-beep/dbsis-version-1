<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel erp-panel-flush">
    <div class="erp-toolbar">
        <form method="GET" action="<?= site_url('course') ?>" class="erp-filter-bar">
            <div class="erp-search-input-wrap">
                <?= erpIcon('search', 15) ?>
                <input type="text" name="search" placeholder="Search course name or code..." value="<?= e($search) ?>">
            </div>
            <select name="department_id">
                <option value="">All Departments</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?= (int)$d['id'] ?>" <?= (string)$deptFilter === (string)$d['id'] ? 'selected' : '' ?>><?= e($d['departmentname']) ?></option>
                <?php endforeach; ?>
            </select>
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
            <thead><tr><th>Code</th><th>Course Name</th><th>Department</th><th>Duration / Sems</th><th class="num">Students</th><th class="num">Fee</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($courses): foreach ($courses as $row): ?>
                <tr>
                    <td class="num" style="text-align:left;"><strong><?= e($row['course_code'] ?: '#' . $row['id']) ?></strong></td>
                    <td class="erp-cell-primary"><?= e($row['coursename']) ?></td>
                    <td><?= e($row['departmentname'] ?? '—') ?></td>
                    <td><span><?= e($row['duration'] ?? '—') ?></span><span class="erp-cell-sub"><?= (int)$row['total_semesters'] ?> semesters</span></td>
                    <td class="num"><?= (int)$row['student_count'] ?></td>
                    <td class="num">₹<?= number_format((float)$row['fee'], 2) ?></td>
                    <td><span class="erp-badge <?= $row['status'] === 'Active' ? 'erp-badge-active' : 'erp-badge-inactive' ?>"><?= e($row['status']) ?></span></td>
                    <td>
                        <div class="erp-actions">
                            <a href="<?= site_url('course/view/' . (int)$row['id']) ?>" class="erp-btn erp-btn-info erp-btn-sm">View</a>
                            <?php if (has_permission('course.edit')): ?>
                                <a href="<?= site_url('course/edit/' . (int)$row['id']) ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Edit</a>
                            <?php endif; ?>
                            <?php if (has_permission('course.delete')): ?>
                                <form method="POST" action="<?= site_url('course/delete') ?>" data-confirm="Delete course '<?= e($row['coursename']) ?>'?" style="margin:0;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                    <button type="submit" class="erp-btn erp-btn-danger erp-btn-sm">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="8"><div class="erp-empty-state"><strong>No courses found</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
