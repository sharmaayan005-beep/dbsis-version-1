<aside class="erp-sidebar" id="erpSidebar" aria-label="Primary Navigation">
    <div class="erp-sidebar-brand">
        <a href="<?= site_url($isStudent ? 'student' : '/') ?>" class="erp-brand-link">
            <span class="erp-logo">D</span>
            <span class="erp-brand-text">
                <strong>DBSIS</strong>
                <small><?= $isStudent ? 'Student Portal' : 'College ERP' ?></small>
            </span>
        </a>
        <button type="button" class="erp-collapse-btn" id="sidebarCollapseBtn" aria-label="Toggle sidebar width" aria-expanded="true" title="Toggle sidebar">
            <?= erpIcon('panel-left', 15) ?>
        </button>
        <button type="button" class="erp-sidebar-close" id="sidebarCloseBtn" aria-label="Close navigation menu" title="Close menu">
            <?= erpIcon('x', 16) ?>
        </button>
    </div>

    <nav class="erp-sidebar-nav">
        <?php if ($isStudent): ?>
            <div class="erp-menu-heading">Student Portal</div>
            <a href="<?= site_url('student') ?>" class="erp-nav-link <?= $isExactPath('student') ? 'active' : '' ?>" data-tooltip="Portal Home">
                <span class="erp-nav-icon"><?= erpIcon('dashboard', 16) ?></span>
                <span class="erp-nav-label">Dashboard &amp; Quick Links</span>
            </a>
            <a href="<?= site_url('student/notices') ?>" class="erp-nav-link <?= $isExactPath('student/notices') ? 'active' : '' ?>" data-tooltip="Campus Notices">
                <span class="erp-nav-icon"><?= erpIcon('megaphone', 16) ?></span>
                <span class="erp-nav-label">Campus Notices</span>
            </a>
            <a href="<?= site_url('notifications') ?>" class="erp-nav-link <?= $isNavPrefix('notifications') ? 'active' : '' ?>" data-tooltip="Notifications">
                <span class="erp-nav-icon"><?= erpIcon('bell', 16) ?></span>
                <span class="erp-nav-label">Notifications<?= $unreadNotificationsCount > 0 ? (' (' . $unreadNotificationsCount . ')') : '' ?></span>
            </a>

            <div class="erp-menu-heading">My Academics</div>
            <a href="<?= site_url('student/attendance') ?>" class="erp-nav-link <?= $isExactPath('student/attendance') ? 'active' : '' ?>" data-tooltip="Attendance Status">
                <span class="erp-nav-icon"><?= erpIcon('clipboard-check', 16) ?></span>
                <span class="erp-nav-label">Attendance Status</span>
            </a>
            <a href="<?= site_url('student/timetable') ?>" class="erp-nav-link <?= $isExactPath('student/timetable') ? 'active' : '' ?>" data-tooltip="Timetable">
                <span class="erp-nav-icon"><?= erpIcon('calendar', 16) ?></span>
                <span class="erp-nav-label">Class Timetable</span>
            </a>
            <a href="<?= site_url('student/tests') ?>" class="erp-nav-link <?= ($isExactPath('student/tests') || $isNavPrefix('student/take-test')) ? 'active' : '' ?>" data-tooltip="Online Tests">
                <span class="erp-nav-icon"><?= erpIcon('book-open', 16) ?></span>
                <span class="erp-nav-label">Online Tests</span>
            </a>

            <div class="erp-menu-heading">Exams &amp; Quick Links</div>
            <a href="<?= site_url('student/exam-form') ?>" class="erp-nav-link <?= ($isExactPath('student/exam-form') || $isExactPath('student/admit-card')) ? 'active' : '' ?>" data-tooltip="Exam Form &amp; Admit Card">
                <span class="erp-nav-icon"><?= erpIcon('award', 16) ?></span>
                <span class="erp-nav-label">Exam Form &amp; Admit Card</span>
            </a>
            <a href="<?= site_url('student/results') ?>" class="erp-nav-link <?= $isExactPath('student/results') ? 'active' : '' ?>" data-tooltip="My Results">
                <span class="erp-nav-icon"><?= erpIcon('bar-chart', 16) ?></span>
                <span class="erp-nav-label">My Results</span>
            </a>

            <div class="erp-menu-heading">My Finance</div>
            <a href="<?= site_url('student/fees') ?>" class="erp-nav-link <?= ($isExactPath('student/fees') || $isExactPath('student/pay-fee') || $isNavPrefix('student/receipt')) ? 'active' : '' ?>" data-tooltip="Fees &amp; Payment">
                <span class="erp-nav-icon"><?= erpIcon('wallet', 16) ?></span>
                <span class="erp-nav-label">Fees &amp; Online Payment</span>
            </a>
        <?php else: ?>
            <div class="erp-menu-heading">Overview</div>
            <a href="<?= site_url('/') ?>" class="erp-nav-link <?= $isExactPath('') ? 'active' : '' ?>" data-tooltip="Dashboard">
                <span class="erp-nav-icon"><?= erpIcon('dashboard', 16) ?></span>
                <span class="erp-nav-label">Dashboard</span>
            </a>
            <a href="<?= site_url('notifications') ?>" class="erp-nav-link <?= $isNavPrefix('notifications') ? 'active' : '' ?>" data-tooltip="Notifications">
                <span class="erp-nav-icon"><?= erpIcon('bell', 16) ?></span>
                <span class="erp-nav-label">Notifications<?= $unreadNotificationsCount > 0 ? (' (' . $unreadNotificationsCount . ')') : '' ?></span>
            </a>

            <?php if (has_permission('department.view') || has_permission('course.view') || has_permission('student.view') || has_permission('reports.view') || has_permission('faculty.view')): ?>
                <div class="erp-menu-heading">Academics</div>
                <?php if (has_permission('department.view')): ?>
                    <a href="<?= site_url('department') ?>" class="erp-nav-link <?= $isNavPrefix('department') ? 'active' : '' ?>" data-tooltip="Departments">
                        <span class="erp-nav-icon"><?= erpIcon('building', 16) ?></span>
                        <span class="erp-nav-label">Departments</span>
                    </a>
                <?php endif; ?>
                <?php if (has_permission('course.view')): ?>
                    <a href="<?= site_url('course') ?>" class="erp-nav-link <?= $isNavPrefix('course') ? 'active' : '' ?>" data-tooltip="Courses">
                        <span class="erp-nav-icon"><?= erpIcon('book', 16) ?></span>
                        <span class="erp-nav-label">Courses</span>
                    </a>
                <?php endif; ?>
                <?php if (has_permission('student.view')): ?>
                    <a href="<?= site_url('students') ?>" class="erp-nav-link <?= ($isNavPrefix('students') && !$isExactPath('students/semester-report')) ? 'active' : '' ?>" data-tooltip="Students">
                        <span class="erp-nav-icon"><?= erpIcon('graduation-cap', 16) ?></span>
                        <span class="erp-nav-label">Students</span>
                    </a>
                <?php endif; ?>
                <?php if (has_permission('student.view') || has_permission('reports.view')): ?>
                    <a href="<?= site_url('students/semester-report') ?>" class="erp-nav-link <?= $isExactPath('students/semester-report') ? 'active' : '' ?>" data-tooltip="Semester Data">
                        <span class="erp-nav-icon"><?= erpIcon('layers', 16) ?></span>
                        <span class="erp-nav-label">Semester Data</span>
                    </a>
                <?php endif; ?>
                <?php if (has_permission('faculty.view')): ?>
                    <a href="<?= site_url('faculty') ?>" class="erp-nav-link <?= $isNavPrefix('faculty') ? 'active' : '' ?>" data-tooltip="Faculty Directory">
                        <span class="erp-nav-icon"><?= erpIcon('users', 16) ?></span>
                        <span class="erp-nav-label">Faculty Directory</span>
                    </a>
                <?php endif; ?>
            <?php endif; ?>

            <?php if (has_permission('subject.view') || has_permission('timetable.view') || has_permission('attendance.view') || has_permission('exam.view')): ?>
                <div class="erp-menu-heading">Examinations &amp; Schedule</div>
                <?php if (has_permission('subject.view')): ?>
                    <a href="<?= site_url('subjects') ?>" class="erp-nav-link <?= $isNavPrefix('subjects') ? 'active' : '' ?>" data-tooltip="Subjects">
                        <span class="erp-nav-icon"><?= erpIcon('book-open', 16) ?></span>
                        <span class="erp-nav-label">Subjects</span>
                    </a>
                <?php endif; ?>
                <?php if (has_permission('timetable.view')): ?>
                    <a href="<?= site_url('timetable') ?>" class="erp-nav-link <?= $isNavPrefix('timetable') ? 'active' : '' ?>" data-tooltip="Timetable">
                        <span class="erp-nav-icon"><?= erpIcon('calendar', 16) ?></span>
                        <span class="erp-nav-label">Timetable</span>
                    </a>
                <?php endif; ?>
                <?php if (has_permission('attendance.view')): ?>
                    <a href="<?= site_url('attendance') ?>" class="erp-nav-link <?= $isNavPrefix('attendance') ? 'active' : '' ?>" data-tooltip="Attendance">
                        <span class="erp-nav-icon"><?= erpIcon('clipboard-check', 16) ?></span>
                        <span class="erp-nav-label">Attendance</span>
                    </a>
                <?php endif; ?>
                <?php if (has_permission('exam.view')): ?>
                    <a href="<?= site_url('examination') ?>" class="erp-nav-link <?= $isNavPrefix('examination') ? 'active' : '' ?>" data-tooltip="Examinations">
                        <span class="erp-nav-icon"><?= erpIcon('award', 16) ?></span>
                        <span class="erp-nav-label">Examinations</span>
                    </a>
                <?php endif; ?>
            <?php endif; ?>

            <?php if (has_permission('fees.view')): ?>
                <div class="erp-menu-heading">Finance</div>
                <a href="<?= site_url('fees') ?>" class="erp-nav-link <?= $isExactPath('fees') ? 'active' : '' ?>" data-tooltip="Fee Overview">
                    <span class="erp-nav-icon"><?= erpIcon('wallet', 16) ?></span>
                    <span class="erp-nav-label">Fee Overview</span>
                </a>
                <a href="<?= site_url('fees/structures') ?>" class="erp-nav-link <?= ($isExactPath('fees/structures') || $isNavPrefix('fees/structure-edit')) ? 'active' : '' ?>" data-tooltip="Fee Structures">
                    <span class="erp-nav-icon"><?= erpIcon('sliders', 16) ?></span>
                    <span class="erp-nav-label">Fee Structures</span>
                </a>
                <a href="<?= site_url('fees/dues') ?>" class="erp-nav-link <?= ($isExactPath('fees/dues') || $isNavPrefix('fees/collect') || $isNavPrefix('fees/assign') || $isNavPrefix('fees/invoice-edit')) ? 'active' : '' ?>" data-tooltip="Pending Dues">
                    <span class="erp-nav-icon"><?= erpIcon('credit-card', 16) ?></span>
                    <span class="erp-nav-label">Pending Dues</span>
                </a>
                <a href="<?= site_url('fees/receipts') ?>" class="erp-nav-link <?= ($isExactPath('fees/receipts') || $isNavPrefix('fees/receipt')) ? 'active' : '' ?>" data-tooltip="Receipts">
                    <span class="erp-nav-icon"><?= erpIcon('receipt', 16) ?></span>
                    <span class="erp-nav-label">Receipts</span>
                </a>
            <?php endif; ?>

            <?php if (has_permission('library.view') || has_permission('notices.view') || has_permission('reports.view') || $canManageUsers || $canManageRoles): ?>
                <div class="erp-menu-heading">Administration</div>
                <?php if (has_permission('library.view')): ?>
                    <a href="<?= site_url('library') ?>" class="erp-nav-link <?= $isNavPrefix('library') ? 'active' : '' ?>" data-tooltip="Library">
                        <span class="erp-nav-icon"><?= erpIcon('library', 16) ?></span>
                        <span class="erp-nav-label">Library</span>
                    </a>
                <?php endif; ?>
                <?php if (has_permission('notices.view')): ?>
                    <a href="<?= site_url('notices') ?>" class="erp-nav-link <?= $isNavPrefix('notices') ? 'active' : '' ?>" data-tooltip="Notices">
                        <span class="erp-nav-icon"><?= erpIcon('megaphone', 16) ?></span>
                        <span class="erp-nav-label">Notices</span>
                    </a>
                <?php endif; ?>
                <?php if (has_permission('reports.view')): ?>
                    <a href="<?= site_url('reports') ?>" class="erp-nav-link <?= $isNavPrefix('reports') ? 'active' : '' ?>" data-tooltip="Reports">
                        <span class="erp-nav-icon"><?= erpIcon('bar-chart', 16) ?></span>
                        <span class="erp-nav-label">Reports</span>
                    </a>
                <?php endif; ?>
                <?php if ($canManageUsers): ?>
                    <a href="<?= site_url('users') ?>" class="erp-nav-link <?= $isNavPrefix('users') ? 'active' : '' ?>" data-tooltip="Users">
                        <span class="erp-nav-icon"><?= erpIcon('users', 16) ?></span>
                        <span class="erp-nav-label">Users</span>
                    </a>
                <?php endif; ?>
                <?php if ($canManageRoles): ?>
                    <a href="<?= site_url('roles') ?>" class="erp-nav-link <?= $isNavPrefix('roles') ? 'active' : '' ?>" data-tooltip="Roles &amp; Permissions">
                        <span class="erp-nav-icon"><?= erpIcon('shield', 16) ?></span>
                        <span class="erp-nav-label">Roles &amp; Permissions</span>
                    </a>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
    </nav>

    <div class="erp-sidebar-bottom">
        <span class="erp-logo" style="width:28px;height:28px;font-size:13px;">D</span>
        <div class="erp-sidebar-bottom-text">
            <strong><?= $isStudent ? 'DBSIS Student' : 'DBSIS Console' ?></strong>
            <small><?= $isStudent ? 'Student Portal v2.0 (CI4)' : 'Administration v2.0 (CI4)' ?></small>
        </div>
    </div>
</aside>
