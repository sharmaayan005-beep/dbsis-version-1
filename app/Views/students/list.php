<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel erp-panel-flush">
    <div class="erp-toolbar">
        <form method="GET" action="<?= site_url('students') ?>" class="erp-filter-bar">
            <div class="erp-search-input-wrap"><?= erpIcon('search', 15) ?><input type="text" name="search" placeholder="Admission no, roll no, name, email..." value="<?= e($search) ?>"></div>
            <select name="department_id">
                <option value="">All Departments</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?= (int)$d['id'] ?>" <?= (string)$deptFilter === (string)$d['id'] ? 'selected' : '' ?>><?= e($d['departmentname']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="course_id">
                <option value="">All Courses</option>
                <?php foreach ($courses as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (string)$courseFilter === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['coursename']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="semester">
                <option value="">All Semesters</option>
                <?php for ($s = 1; $s <= 10; $s++): ?>
                    <option value="<?= $s ?>" <?= (string)$semFilter === (string)$s ? 'selected' : '' ?>>Semester <?= $s ?></option>
                <?php endfor; ?>
            </select>
            <select name="status">
                <option value="">All Status</option>
                <?php foreach (['Active', 'Inactive', 'Graduated', 'Suspended'] as $st): ?>
                    <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="erp-btn erp-btn-secondary">Filter</button>
        </form>
    </div>

    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Admission / Roll</th>
                    <th>Student</th>
                    <th>Department &amp; Course</th>
                    <th class="num">Sem</th>
                    <th>Portal</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($students): foreach ($students as $st): ?>
                <tr>
                    <td>
                        <div class="erp-cell-primary num" style="text-align:left;"><?= e($st['admission_no']) ?></div>
                        <?php if (!empty($st['roll_no'])): ?><span class="erp-cell-sub">Roll: <?= e($st['roll_no']) ?></span><?php endif; ?>
                    </td>
                    <td>
                        <a href="<?= site_url('students/profile/' . (int)$st['id']) ?>" class="erp-cell-primary" style="color:var(--brand);text-decoration:none;"><?= e($st['fullname']) ?></a>
                        <span class="erp-cell-sub"><?= e($st['email']) ?></span>
                    </td>
                    <td>
                        <div class="erp-cell-primary"><?= e($st['coursename']) ?></div>
                        <span class="erp-cell-sub"><?= e($st['departmentname']) ?></span>
                    </td>
                    <td class="num">Sem <?= (int)$st['current_semester'] ?></td>
                    <td><span class="erp-badge <?= !empty($st['portal_enabled']) ? 'erp-badge-active' : 'erp-badge-inactive' ?>"><?= !empty($st['portal_enabled']) ? 'Enabled' : 'Disabled' ?></span></td>
                    <td><span class="erp-badge <?= $st['status'] === 'Active' ? 'erp-badge-active' : 'erp-badge-pending' ?>"><?= e($st['status']) ?></span></td>
                    <td>
                        <div class="erp-actions">
                            <a href="<?= site_url('students/profile/' . (int)$st['id']) ?>" class="erp-btn erp-btn-info erp-btn-sm">Profile</a>
                            <?php if (has_permission('student.edit')): ?><a href="<?= site_url('students/edit/' . (int)$st['id']) ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Edit</a><?php endif; ?>
                            <?php if (has_permission('student.delete')): ?>
                                <form method="POST" action="<?= site_url('students/delete') ?>" data-confirm="Delete student '<?= e($st['fullname']) ?>'?" style="margin:0;">
                                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$st['id'] ?>">
                                    <button type="submit" class="erp-btn erp-btn-danger erp-btn-sm">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="7"><div class="erp-empty-state"><strong>No students matched your filters</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
