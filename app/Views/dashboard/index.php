<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<?php if ($isLimitedUser): ?>
    <div class="erp-panel">
        <div class="erp-empty-state">
            <strong>Welcome, <?= e(session()->get('admin_name')) ?></strong>
            <p>Your role (<?= e(session()->get('role_name')) ?>) has no module summary widgets enabled. Use the sidebar or Quick Search to access your permitted sections.</p>
        </div>
    </div>
<?php else: ?>
<section class="erp-stats" aria-label="Operational metrics">
    <?php if ($canViewFees): ?>
    <div class="erp-stat-card">
        <div class="erp-stat-top"><span class="erp-stat-label">Fees Collected</span><span class="erp-stat-icon"><?= erpIcon('wallet', 15) ?></span></div>
        <div class="erp-stat-number">₹<?= number_format($feesCollected, 0) ?></div>
        <div class="erp-stat-note">₹<?= number_format($feesPending, 0) ?> pending dues</div>
    </div>
    <?php endif; ?>
    <?php if ($canViewStudents): ?>
    <div class="erp-stat-card">
        <div class="erp-stat-top"><span class="erp-stat-label">Students</span><span class="erp-stat-icon"><?= erpIcon('graduation-cap', 15) ?></span></div>
        <div class="erp-stat-number"><?= $students ?></div>
        <div class="erp-stat-note"><?= $activeStudents ?> active</div>
    </div>
    <?php endif; ?>
    <?php if ($canViewDepts): ?>
    <div class="erp-stat-card">
        <div class="erp-stat-top"><span class="erp-stat-label">Departments</span><span class="erp-stat-icon"><?= erpIcon('building', 15) ?></span></div>
        <div class="erp-stat-number"><?= $departments ?></div>
        <div class="erp-stat-note"><?= $activeDepartments ?> active</div>
    </div>
    <?php endif; ?>
    <?php if ($canViewCourses): ?>
    <div class="erp-stat-card">
        <div class="erp-stat-top"><span class="erp-stat-label">Courses</span><span class="erp-stat-icon"><?= erpIcon('book', 15) ?></span></div>
        <div class="erp-stat-number"><?= $courses ?></div>
        <div class="erp-stat-note"><?= $activeCourses ?> active</div>
    </div>
    <?php endif; ?>
    <?php if ($canViewFaculty): ?>
    <div class="erp-stat-card">
        <div class="erp-stat-top"><span class="erp-stat-label">Faculty Members</span><span class="erp-stat-icon"><?= erpIcon('graduation-cap', 15) ?></span></div>
        <div class="erp-stat-number"><?= $faculty ?></div>
        <div class="erp-stat-note">Registered staff</div>
    </div>
    <?php endif; ?>
    <?php if ($canViewLibrary): ?>
    <div class="erp-stat-card">
        <div class="erp-stat-top"><span class="erp-stat-label">Library Catalog</span><span class="erp-stat-icon"><?= erpIcon('library', 15) ?></span></div>
        <div class="erp-stat-number"><?= $booksCount ?></div>
        <div class="erp-stat-note"><?= $issuedBooksCount ?> issued</div>
    </div>
    <?php endif; ?>
    <?php if ($canViewAccess): ?>
    <div class="erp-stat-card">
        <div class="erp-stat-top"><span class="erp-stat-label">System Users</span><span class="erp-stat-icon"><?= erpIcon('users', 15) ?></span></div>
        <div class="erp-stat-number"><?= $totalUsers ?></div>
        <div class="erp-stat-note"><?= $activeUsers ?> active · <?= $admins ?> super admin<?= $admins === 1 ? '' : 's' ?></div>
    </div>
    <?php endif; ?>
</section>

<section class="erp-bento-grid" aria-label="Operational overview">
    <div class="erp-bento-stack">
        <?php if ($canViewStudents): ?>
        <div class="erp-panel erp-panel-flush">
            <div class="erp-panel-header">
                <h2>Recent Students</h2>
                <a href="<?= site_url('students') ?>" class="erp-link">View all →</a>
            </div>
            <div class="erp-table-wrap">
                <table class="erp-table">
                    <thead><tr><th>Admission No</th><th>Student</th><th>Course</th><th>Semester</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if ($recentStudents): foreach ($recentStudents as $stu): ?>
                        <tr>
                            <td class="num" style="text-align:left;"><?= e($stu['admission_no']) ?></td>
                            <td class="erp-cell-primary"><a href="<?= site_url('students/profile/' . (int)$stu['id']) ?>" style="color:var(--brand);text-decoration:none;"><?= e($stu['fullname']) ?></a></td>
                            <td><?= e($stu['coursename']) ?></td>
                            <td class="num" style="text-align:left;">Sem <?= (int)$stu['current_semester'] ?></td>
                            <td><span class="erp-badge <?= ($stu['status'] ?? '') === 'Active' ? 'erp-badge-active' : 'erp-badge-role' ?>"><?= e($stu['status']) ?></span></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="5"><div class="erp-empty-state"><strong>No students enrolled yet</strong></div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($canViewCourses): ?>
        <div class="erp-panel erp-panel-flush">
            <div class="erp-panel-header">
                <h2>Recent Courses</h2>
                <a href="<?= site_url('course') ?>" class="erp-link">View all →</a>
            </div>
            <div class="erp-table-wrap">
                <table class="erp-table">
                    <thead><tr><th>Course</th><th>Department</th><th>Status</th><th class="num">Fee</th></tr></thead>
                    <tbody>
                    <?php if ($recentCourses): foreach ($recentCourses as $c): ?>
                        <tr>
                            <td><span class="erp-cell-primary"><?= e($c['coursename']) ?></span><span class="erp-cell-sub"><?= e($c['duration'] ?? '—') ?></span></td>
                            <td><?= e($c['departmentname'] ?? '—') ?></td>
                            <td><span class="erp-badge <?= $c['status'] === 'Active' ? 'erp-badge-active' : 'erp-badge-inactive' ?>"><?= e($c['status']) ?></span></td>
                            <td class="num">₹<?= number_format((float)$c['fee'], 2) ?></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="4"><div class="erp-empty-state"><strong>No courses yet</strong></div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="erp-bento-stack">
        <div class="erp-panel">
            <div class="erp-panel-header"><h2>Quick Actions</h2></div>
            <div class="erp-quick-list">
                <?php if (has_permission('student.create')): ?>
                    <a href="<?= site_url('students/add') ?>" class="erp-quick-item"><span class="erp-quick-item-left"><span class="erp-quick-item-icon"><?= erpIcon('user-plus', 15) ?></span><span>Enroll Student</span></span><span>›</span></a>
                <?php endif; ?>
                <?php if (has_permission('student.view') || has_permission('reports.view')): ?>
                    <a href="<?= site_url('students/semester-report') ?>" class="erp-quick-item"><span class="erp-quick-item-left"><span class="erp-quick-item-icon"><?= erpIcon('layers', 15) ?></span><span>Semester-Wise Data &amp; Excel</span></span><span>›</span></a>
                <?php endif; ?>
                <?php if (has_permission('fees.manage')): ?>
                    <a href="<?= site_url('fees/collect') ?>" class="erp-quick-item"><span class="erp-quick-item-left"><span class="erp-quick-item-icon"><?= erpIcon('credit-card', 15) ?></span><span>Record Payment</span></span><span>›</span></a>
                <?php endif; ?>
                <?php if (has_permission('attendance.manage')): ?>
                    <a href="<?= site_url('attendance/mark') ?>" class="erp-quick-item"><span class="erp-quick-item-left"><span class="erp-quick-item-icon"><?= erpIcon('clipboard-check', 15) ?></span><span>Mark Attendance</span></span><span>›</span></a>
                <?php endif; ?>
                <?php if (has_permission('library.manage')): ?>
                    <a href="<?= site_url('library/issue') ?>" class="erp-quick-item"><span class="erp-quick-item-left"><span class="erp-quick-item-icon"><?= erpIcon('library', 15) ?></span><span>Issue Library Book</span></span><span>›</span></a>
                <?php endif; ?>
                <?php if (has_permission('reports.view')): ?>
                    <a href="<?= site_url('reports') ?>" class="erp-quick-item"><span class="erp-quick-item-left"><span class="erp-quick-item-icon"><?= erpIcon('bar-chart', 15) ?></span><span>Executive Reports</span></span><span>›</span></a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($canViewNotices): ?>
        <div class="erp-panel erp-panel-flush">
            <div class="erp-panel-header">
                <h2>Latest Campus Notices</h2>
                <a href="<?= site_url('notices') ?>" class="erp-link">Notice Board →</a>
            </div>
            <div class="erp-table-wrap">
                <table class="erp-table">
                    <tbody>
                    <?php if ($recentNotices): foreach ($recentNotices as $nt): ?>
                        <tr>
                            <td><a href="<?= site_url('notices/view/' . (int)$nt['id']) ?>" class="erp-cell-primary" style="color:var(--brand);text-decoration:none;"><?= e($nt['title']) ?></a><span class="erp-cell-sub"><?= e($nt['category']) ?> · <?= e($nt['publish_date']) ?></span></td>
                            <td><span class="erp-badge erp-badge-muted"><?= e($nt['priority']) ?></span></td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td><div class="erp-empty-state"><strong>No active notices</strong></div></td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($canViewAccess): ?>
        <div class="erp-panel">
            <div class="erp-panel-header"><h2>Access Summary</h2><a href="<?= site_url('roles') ?>" class="erp-link">Roles →</a></div>
            <p class="erp-panel-subtitle">Total RBAC Roles configured: <strong><?= $totalRoles ?></strong></p>
        </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>
<?= $this->endSection() ?>
