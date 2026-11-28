<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel erp-panel-flush">
    <div class="erp-toolbar">
        <form method="GET" action="<?= site_url('students/semester-report') ?>" class="erp-filter-bar">
            <div class="erp-search-input-wrap"><?= erpIcon('search', 15) ?><input type="text" name="search" placeholder="Search admission, roll, name..." value="<?= e($filters['search']) ?>"></div>
            <select name="department_id">
                <option value="0">All Departments</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?= (int)$d['id'] ?>" <?= (int)$filters['department_id'] === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['departmentname']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="course_id">
                <option value="0">All Courses</option>
                <?php foreach ($courses as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (int)$filters['course_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['coursename']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="semester">
                <option value="0">All Semesters</option>
                <?php for ($s = 1; $s <= 10; $s++): ?>
                    <option value="<?= $s ?>" <?= (int)$filters['semester'] === $s ? 'selected' : '' ?>>Semester <?= $s ?></option>
                <?php endfor; ?>
            </select>
            <select name="academic_year">
                <option value="">All Academic Years</option>
                <?php foreach ($academicYears as $ay): ?>
                    <option value="<?= e($ay) ?>" <?= $filters['academic_year'] === $ay ? 'selected' : '' ?>><?= e($ay) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="enrollment_status">
                <option value="">All Term States</option>
                <?php foreach (['Active', 'Promoted', 'Detained', 'Completed', 'Dropped'] as $es): ?>
                    <option value="<?= e($es) ?>" <?= $filters['enrollment_status'] === $es ? 'selected' : '' ?>><?= e($es) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="erp-btn erp-btn-secondary">Filter</button>
        </form>
    </div>

    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Sem</th>
                    <th>Academic Year</th>
                    <th>Admission / Roll</th>
                    <th>Student</th>
                    <th>Course &amp; Dept</th>
                    <th>Term Status</th>
                    <?php if ($scopes['attendance']): ?><th class="num">Att %</th><?php endif; ?>
                    <?php if ($scopes['exams']): ?><th class="num">SGPA</th><?php endif; ?>
                    <?php if ($scopes['fees']): ?><th class="num">Billed</th><th class="num">Due</th><?php endif; ?>
                    <?php if ($scopes['library']): ?><th class="num">Loans</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php if ($rows): foreach ($rows as $r): ?>
                <tr>
                    <td class="erp-cell-primary">Sem <?= (int)$r['semester'] ?></td>
                    <td><?= e($r['academic_year']) ?></td>
                    <td>
                        <div class="num" style="text-align:left; font-weight:600;"><?= e($r['admission_no']) ?></div>
                        <?php if (!empty($r['roll_no_snapshot'] ?: $r['roll_no'])): ?><span class="erp-cell-sub">Roll: <?= e($r['roll_no_snapshot'] ?: $r['roll_no']) ?></span><?php endif; ?>
                    </td>
                    <td>
                        <a href="<?= site_url('students/profile/' . (int)$r['student_id']) ?>" class="erp-cell-primary" style="color:var(--brand);text-decoration:none;"><?= e($r['fullname']) ?></a>
                        <span class="erp-cell-sub"><?= e($r['email']) ?></span>
                    </td>
                    <td>
                        <div class="erp-cell-primary"><?= e($r['coursename']) ?></div>
                        <span class="erp-cell-sub"><?= e($r['departmentname']) ?></span>
                    </td>
                    <td><span class="erp-badge erp-badge-role"><?= e($r['enrollment_status']) ?></span></td>
                    <?php if ($scopes['attendance']): ?><td class="num"><?= $r['attendance_pct'] !== null ? number_format((float)$r['attendance_pct'], 1) . '%' : '—' ?></td><?php endif; ?>
                    <?php if ($scopes['exams']): ?><td class="num"><?= $r['sgpa'] !== null ? number_format((float)$r['sgpa'], 2) : '—' ?></td><?php endif; ?>
                    <?php if ($scopes['fees']): ?><td class="num">₹<?= number_format((float)$r['fees_billed'], 2) ?></td><td class="num">₹<?= number_format((float)$r['fees_balance'], 2) ?></td><?php endif; ?>
                    <?php if ($scopes['library']): ?><td class="num"><?= (int)$r['active_loans'] ?><?= (int)$r['overdue_loans'] > 0 ? ' (' . (int)$r['overdue_loans'] . ' overdue)' : '' ?></td><?php endif; ?>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="11"><div class="erp-empty-state"><strong>No semester records matched</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
