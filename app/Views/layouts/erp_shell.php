<?php
use App\Libraries\NotificationService;

$session = session();
$isStudent = is_student_session();
$adminName = (string)($session->get('admin_name') ?? 'Administrator');
$adminEmail = (string)($session->get('admin_email') ?? '');
$roleLabel = (string)($session->get('role_name') ?? 'Administrator');
$adminInitial = strtoupper(substr($adminName, 0, 1));
$canManageUsers = !$isStudent && has_permission('users.manage');
$canManageRoles = !$isStudent && (has_permission('roles.manage') || has_permission('permissions.manage'));

$notifFeed = NotificationService::getVisible('', 'all', 5, 0);
$unreadNotificationsCount = (int)($notifFeed['unread'] ?? 0);
$recentNavbarNotifications = $notifFeed['rows'] ?? [];

$mapCi4Url = static function (string $rel): string {
    $rel = ltrim($rel, '/');
    return site_url($rel);
};

if ($isStudent) {
    $quickNavRoutes = [
        ['label' => 'Student Dashboard', 'group' => 'Student Portal', 'url' => site_url('student'), 'keywords' => 'home portal overview quick links'],
        ['label' => 'Attendance Status', 'group' => 'My Academics', 'url' => site_url('student/attendance'), 'keywords' => 'present absent percentage compliance'],
        ['label' => 'Class Timetable', 'group' => 'My Academics', 'url' => site_url('student/timetable'), 'keywords' => 'schedule weekly lectures'],
        ['label' => 'Online Tests', 'group' => 'My Academics', 'url' => site_url('student/tests'), 'keywords' => 'mcq quiz exam online test'],
        ['label' => 'Exam Form & Admit Card', 'group' => 'Exams & Quick Links', 'url' => site_url('student/exam-form'), 'keywords' => 'hall ticket exam registration admit card'],
        ['label' => 'My Results & Grades', 'group' => 'Exams & Quick Links', 'url' => site_url('student/results'), 'keywords' => 'marks sgpa gradesheet'],
        ['label' => 'Fees & Online Payment', 'group' => 'My Finance', 'url' => site_url('student/fees'), 'keywords' => 'fee payment invoice dues receipt'],
        ['label' => 'Campus Notices', 'group' => 'Updates', 'url' => site_url('student/notices'), 'keywords' => 'circulars announcements'],
        ['label' => 'Notifications Center', 'group' => 'Updates', 'url' => site_url('notifications'), 'keywords' => 'alerts unread'],
        ['label' => 'My Profile & Personal Details', 'group' => 'Account', 'url' => site_url('profile'), 'keywords' => 'profile account personal details password'],
    ];
} else {
    $quickNavRoutes = [
        ['label' => 'Dashboard', 'group' => 'Overview', 'url' => site_url('/'), 'keywords' => 'home metrics summary'],
        ['label' => 'Notifications Center', 'group' => 'Overview', 'url' => site_url('notifications'), 'keywords' => 'alerts unread messages'],
        ['label' => 'My Profile & Personal Details', 'group' => 'Account', 'url' => site_url('profile'), 'keywords' => 'profile account personal details password'],
    ];
}

if (!$isStudent && has_permission('student.view')) {
    $quickNavRoutes[] = ['label' => 'Students Directory', 'group' => 'Academic', 'url' => site_url('students'), 'keywords' => 'admissions enrollment'];
}
if (!$isStudent && (has_permission('student.view') || has_permission('reports.view'))) {
    $quickNavRoutes[] = ['label' => 'Semester-Wise Data & Excel', 'group' => 'Academic', 'url' => site_url('students/semester-report'), 'keywords' => 'semester excel xlsx export enrolled student'];
}
if (has_permission('student.create')) {
    $quickNavRoutes[] = ['label' => 'Enroll Student', 'group' => 'Academic', 'url' => site_url('students/add'), 'keywords' => 'new admission'];
}
if (has_permission('department.view')) {
    $quickNavRoutes[] = ['label' => 'Departments', 'group' => 'Academic', 'url' => site_url('department'), 'keywords' => 'hod faculty'];
}
if (has_permission('course.view')) {
    $quickNavRoutes[] = ['label' => 'Courses', 'group' => 'Academic', 'url' => site_url('course'), 'keywords' => 'programs curriculum'];
}
if (has_permission('subject.view')) {
    $quickNavRoutes[] = ['label' => 'Subjects', 'group' => 'Operations', 'url' => site_url('subjects'), 'keywords' => 'syllabus credits'];
}
if (has_permission('timetable.view')) {
    $quickNavRoutes[] = ['label' => 'Timetable', 'group' => 'Operations', 'url' => site_url('timetable'), 'keywords' => 'schedule classes'];
}
if (has_permission('attendance.view')) {
    $quickNavRoutes[] = ['label' => 'Attendance Register', 'group' => 'Operations', 'url' => site_url('attendance'), 'keywords' => 'present absent report'];
}
if (has_permission('attendance.manage')) {
    $quickNavRoutes[] = ['label' => 'Mark Attendance', 'group' => 'Operations', 'url' => site_url('attendance/mark'), 'keywords' => 'take attendance'];
}
if (has_permission('exam.view')) {
    $quickNavRoutes[] = ['label' => 'Examinations & Marks', 'group' => 'Operations', 'url' => site_url('examination'), 'keywords' => 'results gradesheet'];
    $quickNavRoutes[] = ['label' => 'Online MCQ Tests', 'group' => 'Operations', 'url' => site_url('examination/online-tests'), 'keywords' => 'quiz online test student'];
    $quickNavRoutes[] = ['label' => 'Exam Forms & Admit Cards', 'group' => 'Operations', 'url' => site_url('examination/exam-forms'), 'keywords' => 'hall ticket clearance'];
}
if (has_permission('fees.view')) {
    $quickNavRoutes[] = ['label' => 'Fee Overview', 'group' => 'Finance', 'url' => site_url('fees'), 'keywords' => 'billing finance'];
    $quickNavRoutes[] = ['label' => 'Fee Structures', 'group' => 'Finance', 'url' => site_url('fees/structures'), 'keywords' => 'invoices bulk'];
    $quickNavRoutes[] = ['label' => 'Pending Dues', 'group' => 'Finance', 'url' => site_url('fees/dues'), 'keywords' => 'overdue receivables'];
    $quickNavRoutes[] = ['label' => 'Payment Receipts', 'group' => 'Finance', 'url' => site_url('fees/receipts'), 'keywords' => 'rcpt transactions'];
}
if (has_permission('fees.manage')) {
    $quickNavRoutes[] = ['label' => 'Record Fee Payment', 'group' => 'Finance', 'url' => site_url('fees/collect'), 'keywords' => 'collect upi cash'];
}
if (has_permission('library.view')) {
    $quickNavRoutes[] = ['label' => 'Library Catalog', 'group' => 'Campus', 'url' => site_url('library'), 'keywords' => 'books isbn'];
    $quickNavRoutes[] = ['label' => 'Library Circulation', 'group' => 'Campus', 'url' => site_url('library/issues'), 'keywords' => 'issued overdue return'];
}
if (has_permission('library.manage')) {
    $quickNavRoutes[] = ['label' => 'Issue Library Book', 'group' => 'Campus', 'url' => site_url('library/issue'), 'keywords' => 'checkout borrow'];
}
if (has_permission('notices.view')) {
    $quickNavRoutes[] = ['label' => 'Campus Notice Board', 'group' => 'Campus', 'url' => site_url('notices'), 'keywords' => 'circulars announcements'];
}
if (has_permission('notices.manage')) {
    $quickNavRoutes[] = ['label' => 'Publish Notice', 'group' => 'Campus', 'url' => site_url('notices/manage'), 'keywords' => 'broadcast circular'];
}
if (has_permission('reports.view')) {
    $quickNavRoutes[] = ['label' => 'Executive Reports & CSV', 'group' => 'Campus', 'url' => site_url('reports'), 'keywords' => 'analytics export download'];
}
if (has_permission('faculty.view')) {
    $quickNavRoutes[] = ['label' => 'Faculty Directory', 'group' => 'Faculty', 'url' => site_url('faculty'), 'keywords' => 'teachers staff'];
}
if ($canManageUsers) {
    $quickNavRoutes[] = ['label' => 'Manage Users', 'group' => 'Access Control', 'url' => site_url('users'), 'keywords' => 'accounts staff'];
}
if ($canManageRoles) {
    $quickNavRoutes[] = ['label' => 'Roles & Permissions', 'group' => 'Access Control', 'url' => site_url('roles'), 'keywords' => 'rbac security'];
}

$uriPath = trim(service('uri')->getPath(), '/');
$isNavPrefix = static fn(string $prefix): bool => $uriPath === trim($prefix, '/') || str_starts_with($uriPath . '/', trim($prefix, '/') . '/');
$isExactPath = static fn(string $path): bool => $uriPath === trim($path, '/');

$flash = erp_flash();
$pageTitle = $pageTitle ?? 'Dashboard';
$pageSubtitle = $pageSubtitle ?? '';
$pageActions = $pageActions ?? '';
if (!isset($breadcrumbs) || !is_array($breadcrumbs)) {
    $breadcrumbs = $isStudent
        ? [['label' => 'Student Portal', 'url' => $isExactPath('student') ? null : site_url('student')]]
        : [['label' => 'Dashboard', 'url' => $isExactPath('') ? null : site_url('/')]];
    if (($isStudent && !$isExactPath('student')) || (!$isStudent && !$isExactPath(''))) {
        $breadcrumbs[] = ['label' => $pageTitle, 'url' => null];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | DBSIS ERP</title>
    <script>
    (function () {
        var t = localStorage.getItem('dbsis_theme');
        if (t !== 'dark' && t !== 'light') {
            t = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        document.documentElement.setAttribute('data-theme', t);
    })();
    </script>
    <link rel="stylesheet" href="<?= base_url('css/erp.css?v=' . (int)(@filemtime(FCPATH . 'css/erp.css') ?: time())) ?>">
    <?= $this->renderSection('head') ?>
</head>
<body>
<script>
if (localStorage.getItem('dbsis_sidebar_collapsed') === '1' && window.innerWidth > 860) {
    document.body.classList.add('sidebar-collapsed');
}
</script>

<div class="erp-mobile-overlay" id="mobileOverlay"></div>

<div class="erp-shell">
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

                <?php if (has_permission('department.view') || has_permission('course.view') || has_permission('student.view') || has_permission('reports.view')): ?>
                    <div class="erp-menu-heading">Academic</div>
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
                <?php endif; ?>

                <?php if (has_permission('subject.view') || has_permission('timetable.view') || has_permission('attendance.view') || has_permission('exam.view')): ?>
                    <div class="erp-menu-heading">Academic Operations</div>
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

                <?php if (has_permission('library.view') || has_permission('notices.view') || has_permission('reports.view')): ?>
                    <div class="erp-menu-heading">Campus &amp; Reports</div>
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
                <?php endif; ?>

                <?php if (has_permission('faculty.view')): ?>
                    <div class="erp-menu-heading">Faculty</div>
                    <a href="<?= site_url('faculty') ?>" class="erp-nav-link <?= $isNavPrefix('faculty') ? 'active' : '' ?>" data-tooltip="Faculty Directory">
                        <span class="erp-nav-icon"><?= erpIcon('graduation-cap', 16) ?></span>
                        <span class="erp-nav-label">Faculty Directory</span>
                    </a>
                <?php endif; ?>

                <?php if ($canManageUsers || $canManageRoles): ?>
                    <div class="erp-menu-heading">Access Control</div>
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

    <div class="erp-workspace">
        <header class="erp-topbar">
            <div class="erp-topbar-left">
                <button class="erp-menu-toggle" id="menuToggle" type="button" aria-label="Open navigation menu" aria-controls="erpSidebar" aria-expanded="false">
                    <?= erpIcon('menu', 18) ?>
                </button>

                <nav class="erp-breadcrumbs" aria-label="Breadcrumb">
                    <?php foreach ($breadcrumbs as $idx => $crumb): ?>
                        <?php if ($idx > 0): ?><span aria-hidden="true">/</span><?php endif; ?>
                        <?php if (!empty($crumb['url'])): ?>
                            <a href="<?= e($crumb['url']) ?>"><?= e($crumb['label']) ?></a>
                        <?php else: ?>
                            <span class="erp-crumb-current"><?= e($crumb['label']) ?></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </nav>
            </div>

            <div class="erp-top-right">
                <div class="erp-nav-search-wrap" id="erpNavSearchWrap">
                    <button type="button" class="erp-top-icon-btn erp-mobile-search-btn" id="mobileSearchToggle" aria-label="Open quick navigation search" aria-expanded="false" title="Quick search (Ctrl+K)">
                        <?= erpIcon('search', 16) ?>
                    </button>

                    <div class="erp-nav-search-box" id="erpNavSearchBox">
                        <span class="erp-nav-search-icon" aria-hidden="true"><?= erpIcon('search', 14) ?></span>
                        <input type="search" id="erpNavSearchInput" class="erp-nav-search-input" placeholder="<?= $isStudent ? 'Quick jump...' : 'Jump to module...' ?>" autocomplete="off" aria-label="Quick jump to module" aria-autocomplete="list" aria-controls="erpNavSearchResults" aria-expanded="false">
                        <kbd class="erp-nav-kbd" aria-hidden="true">Ctrl K</kbd>
                    </div>

                    <div class="erp-nav-dropdown erp-nav-search-results" id="erpNavSearchResults" role="listbox" aria-label="Matching modules" hidden></div>
                </div>

                <button type="button" class="erp-theme-toggle" id="themeToggleBtn" aria-pressed="false" aria-label="Switch to Dark theme" title="Switch to Dark theme">
                    <span class="erp-theme-icon-sun" aria-hidden="true"><?= erpIcon('sun', 15) ?></span>
                    <span class="erp-theme-icon-moon" aria-hidden="true"><?= erpIcon('moon', 15) ?></span>
                    <span class="erp-theme-label" id="themeToggleLabel">Dark</span>
                </button>

                <div class="erp-top-dropdown-wrap" id="notifMenuWrap">
                    <button type="button" class="erp-top-icon-btn" id="notifMenuToggle" aria-haspopup="true" aria-expanded="false" aria-controls="notifMenuPanel" title="Notifications">
                        <?= erpIcon('bell', 16) ?>
                        <?php if ($unreadNotificationsCount > 0): ?>
                            <span class="erp-notif-badge"><?= $unreadNotificationsCount > 99 ? '99+' : $unreadNotificationsCount ?></span>
                        <?php endif; ?>
                    </button>

                    <div class="erp-nav-dropdown erp-notif-panel" id="notifMenuPanel" role="region" aria-label="Recent notifications" hidden>
                        <div class="erp-dropdown-head">
                            <strong>Notifications <?= $unreadNotificationsCount > 0 ? '(' . $unreadNotificationsCount . ')' : '' ?></strong>
                            <?php if ($unreadNotificationsCount > 0): ?>
                                <form method="POST" action="<?= site_url('notifications') ?>" style="margin:0;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="mark_all">
                                    <button type="submit" class="erp-dropdown-link-btn">Mark all read</button>
                                </form>
                            <?php endif; ?>
                        </div>

                        <div class="erp-notif-list">
                            <?php if ($recentNavbarNotifications): ?>
                                <?php foreach ($recentNavbarNotifications as $navNotif): ?>
                                    <?php
                                        $nRead = (int)$navNotif['is_read'] === 1;
                                        $rawLink = ltrim((string)($navNotif['link_url'] ?? ''), '/');
                                        if ($isStudent && str_starts_with($rawLink, 'notices')) {
                                            $rawLink = 'student/notices';
                                        }
                                        $nHref = $rawLink !== '' ? $mapCi4Url($rawLink) : site_url('notifications');
                                    ?>
                                    <a href="<?= e($nHref) ?>" class="erp-notif-item <?= $nRead ? '' : 'unread' ?>">
                                        <div class="erp-notif-item-top">
                                            <span class="erp-badge erp-badge-muted"><?= e($navNotif['category']) ?></span>
                                            <small><?= e(date('d M, H:i', strtotime($navNotif['created_at']))) ?></small>
                                        </div>
                                        <div class="erp-notif-item-title"><?= e($navNotif['title']) ?></div>
                                        <div class="erp-notif-item-msg"><?= e($navNotif['message']) ?></div>
                                    </a>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="erp-notif-empty">All caught up — no recent notifications.</div>
                            <?php endif; ?>
                        </div>

                        <a href="<?= site_url('notifications') ?>" class="erp-dropdown-foot">View all notifications →</a>
                    </div>
                </div>

                <a href="<?= site_url('profile') ?>"
                   class="erp-top-icon-btn <?= $isNavPrefix('profile') ? 'active' : '' ?>"
                   aria-label="My Profile &amp; Personal Details"
                   title="My Profile &amp; Personal Details">
                    <?= erpIcon('user', 16) ?>
                </a>

                <div class="erp-top-dropdown-wrap" id="userMenuWrap">
                    <button type="button" class="erp-user erp-user-btn" id="userMenuToggle" aria-haspopup="menu" aria-expanded="false" aria-controls="userMenuPanel">
                        <span class="erp-avatar" aria-hidden="true"><?= e($adminInitial) ?></span>
                        <span class="erp-user-info">
                            <strong><?= e($adminName) ?></strong>
                            <small><?= e($roleLabel) ?></small>
                        </span>
                        <span class="erp-user-caret" aria-hidden="true"><?= erpIcon('chevron-down', 14) ?></span>
                    </button>

                    <div class="erp-nav-dropdown erp-user-panel" id="userMenuPanel" role="menu" aria-label="Account menu" hidden>
                        <div class="erp-user-panel-header">
                            <strong><?= e($adminName) ?></strong>
                            <?php if ($adminEmail !== ''): ?><small><?= e($adminEmail) ?></small><?php endif; ?>
                            <span class="erp-badge erp-badge-role" style="margin-top:6px;"><?= e($roleLabel) ?></span>
                        </div>

                        <div class="erp-user-panel-links">
                            <a href="<?= site_url($isStudent ? 'student' : '/') ?>" class="erp-dropdown-item" role="menuitem">
                                <?= erpIcon('dashboard', 14) ?>
                                <span><?= $isStudent ? 'Student Portal' : 'Dashboard' ?></span>
                            </a>
                            <a href="<?= site_url('profile') ?>" class="erp-dropdown-item" role="menuitem">
                                <?= erpIcon('user', 14) ?>
                                <span>My Profile</span>
                            </a>
                            <a href="<?= site_url('notifications') ?>" class="erp-dropdown-item" role="menuitem">
                                <?= erpIcon('bell', 14) ?>
                                <span>Notifications<?= $unreadNotificationsCount > 0 ? ' (' . $unreadNotificationsCount . ')' : '' ?></span>
                            </a>
                            <?php if (has_permission('reports.view')): ?>
                                <a href="<?= site_url('reports') ?>" class="erp-dropdown-item" role="menuitem">
                                    <?= erpIcon('bar-chart', 14) ?>
                                    <span>Executive Reports</span>
                                </a>
                            <?php endif; ?>
                        </div>

                        <div class="erp-user-panel-foot">
                            <form action="<?= site_url('logout') ?>" method="POST" data-confirm="Are you sure you want to sign out of your DBSIS session?" data-confirm-title="Sign Out" data-confirm-btn="Sign Out" style="margin:0;">
                                <?= csrf_field() ?>
                                <button type="submit" class="erp-dropdown-item erp-dropdown-danger" role="menuitem">
                                    <?= erpIcon('log-out', 14) ?>
                                    <span>Sign Out</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <script>
        window.__DBSIS_NAV_ROUTES = <?= json_encode($quickNavRoutes, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
        </script>

        <main class="erp-main">
            <div class="erp-page-header">
                <div>
                    <h1 class="erp-page-title"><?= e($pageTitle) ?></h1>
                    <?php if ($pageSubtitle !== ''): ?><p class="erp-page-subtitle"><?= e($pageSubtitle) ?></p><?php endif; ?>
                </div>
                <?php if ($pageActions !== ''): ?><div class="erp-page-actions"><?= $pageActions ?></div><?php endif; ?>
            </div>

            <?php if ($flash): ?>
                <?php
                    $fType = $flash['type'] ?? 'info';
                    $fClass = $fType === 'error' ? 'erp-alert-error' : ($fType === 'warning' ? 'erp-alert-warning' : 'erp-alert-success');
                    $fIcon = $fType === 'error' ? 'alert-circle' : 'check-circle';
                ?>
                <div class="erp-alert <?= $fClass ?>" role="status">
                    <?= erpIcon($fIcon, 16) ?>
                    <span><?= e($flash['message'] ?? '') ?></span>
                </div>
            <?php endif; ?>

            <?= $this->renderSection('content') ?>
        </main>

        <footer class="erp-footer">
            <span>© <?= date('Y') ?> DBSIS College ERP Management System</span>
            <span>CodeIgniter 4 MVC Architecture</span>
        </footer>
    </div>
</div>

<div class="erp-modal-backdrop" id="erpConfirmModal" role="dialog" aria-modal="true" aria-labelledby="erpConfirmTitle" aria-describedby="erpConfirmMessage">
    <div class="erp-modal">
        <div class="erp-modal-header">
            <div class="erp-modal-icon" aria-hidden="true"><?= erpIcon('alert-circle', 18) ?></div>
            <div>
                <h2 id="erpConfirmTitle">Confirm Action</h2>
                <p id="erpConfirmMessage">Are you sure you want to proceed?</p>
            </div>
        </div>
        <div class="erp-modal-actions">
            <button type="button" class="erp-btn erp-btn-secondary" id="erpConfirmCancel">Cancel</button>
            <button type="button" class="erp-btn erp-btn-danger-solid" id="erpConfirmSubmit">Confirm</button>
        </div>
    </div>
</div>

<script>
(function () {
    const body = document.body;
    const sidebar = document.getElementById('erpSidebar');
    const overlay = document.getElementById('mobileOverlay');
    const menuToggle = document.getElementById('menuToggle');
    const collapseBtn = document.getElementById('sidebarCollapseBtn');
    const sidebarCloseBtn = document.getElementById('sidebarCloseBtn');

    function openMobileMenu() {
        if (!sidebar || !overlay) return;
        sidebar.classList.add('open');
        overlay.classList.add('show');
        if (menuToggle) menuToggle.setAttribute('aria-expanded', 'true');
        if (sidebarCloseBtn && window.innerWidth <= 860) sidebarCloseBtn.focus();
    }
    function closeMobileMenu(restoreFocus) {
        if (!sidebar || !overlay) return;
        const wasOpen = sidebar.classList.contains('open');
        sidebar.classList.remove('open');
        overlay.classList.remove('show');
        if (menuToggle) {
            menuToggle.setAttribute('aria-expanded', 'false');
            if (restoreFocus && wasOpen) menuToggle.focus();
        }
    }
    if (menuToggle && sidebar && overlay) {
        menuToggle.addEventListener('click', () => sidebar.classList.contains('open') ? closeMobileMenu(false) : openMobileMenu());
        overlay.addEventListener('click', () => closeMobileMenu(true));
    }
    if (sidebarCloseBtn) sidebarCloseBtn.addEventListener('click', () => closeMobileMenu(true));
    if (sidebar) {
        sidebar.querySelectorAll('.erp-nav-link').forEach((link) => {
            link.addEventListener('click', () => { if (window.innerWidth <= 860) closeMobileMenu(false); });
            const updateTooltipPos = () => {
                const rect = link.getBoundingClientRect();
                link.style.setProperty('--tt-top', Math.round(rect.top + rect.height / 2) + 'px');
            };
            link.addEventListener('mouseenter', updateTooltipPos);
            link.addEventListener('focus', updateTooltipPos);
        });
        const activeNav = sidebar.querySelector('.erp-nav-link.active');
        if (activeNav && typeof activeNav.scrollIntoView === 'function') activeNav.scrollIntoView({ block: 'nearest' });
    }
    if (collapseBtn) {
        collapseBtn.setAttribute('aria-expanded', body.classList.contains('sidebar-collapsed') ? 'false' : 'true');
        collapseBtn.addEventListener('click', () => {
            const collapsed = body.classList.toggle('sidebar-collapsed');
            localStorage.setItem('dbsis_sidebar_collapsed', collapsed ? '1' : '0');
            collapseBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        });
    }
    window.addEventListener('resize', () => { if (window.innerWidth > 860) closeMobileMenu(false); });

    const notifToggle = document.getElementById('notifMenuToggle');
    const notifPanel = document.getElementById('notifMenuPanel');
    const userToggle = document.getElementById('userMenuToggle');
    const userPanel = document.getElementById('userMenuPanel');
    const searchWrap = document.getElementById('erpNavSearchWrap');
    const mobileSearchToggle = document.getElementById('mobileSearchToggle');
    const searchInput = document.getElementById('erpNavSearchInput');
    const searchResults = document.getElementById('erpNavSearchResults');

    function closeAllNavbarMenus(except) {
        if (except !== 'notif' && notifToggle && notifPanel) { notifPanel.hidden = true; notifToggle.setAttribute('aria-expanded', 'false'); }
        if (except !== 'user' && userToggle && userPanel) { userPanel.hidden = true; userToggle.setAttribute('aria-expanded', 'false'); }
        if (except !== 'search') {
            if (searchWrap) searchWrap.classList.remove('search-open');
            if (mobileSearchToggle) mobileSearchToggle.setAttribute('aria-expanded', 'false');
            if (searchResults) searchResults.hidden = true;
            if (searchInput) searchInput.setAttribute('aria-expanded', 'false');
        }
    }
    if (notifToggle && notifPanel) {
        notifToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            const willOpen = notifPanel.hidden;
            closeAllNavbarMenus('notif');
            notifPanel.hidden = !willOpen;
            notifToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        });
    }
    if (userToggle && userPanel) {
        userToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            const willOpen = userPanel.hidden;
            closeAllNavbarMenus('user');
            userPanel.hidden = !willOpen;
            userToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        });
    }
    const navRoutes = Array.isArray(window.__DBSIS_NAV_ROUTES) ? window.__DBSIS_NAV_ROUTES : [];
    let searchActiveIndex = -1;
    function renderSearchMatches(query) {
        if (!searchResults || !searchInput) return;
        const term = (query || '').trim().toLowerCase();
        const matches = navRoutes.filter((item) => !term || (item.label + ' ' + item.group + ' ' + (item.keywords || '')).toLowerCase().indexOf(term) !== -1).slice(0, 8);
        searchResults.textContent = '';
        searchActiveIndex = matches.length > 0 ? 0 : -1;
        if (!matches.length) {
            const empty = document.createElement('div');
            empty.className = 'erp-search-empty';
            empty.textContent = 'No matching module found';
            searchResults.appendChild(empty);
        } else {
            matches.forEach((item, idx) => {
                const a = document.createElement('a');
                a.href = item.url;
                a.className = 'erp-search-result-item' + (idx === 0 ? ' is-active' : '');
                a.setAttribute('role', 'option');
                const lbl = document.createElement('span'); lbl.textContent = item.label;
                const grp = document.createElement('span'); grp.className = 'erp-search-result-group'; grp.textContent = item.group;
                a.appendChild(lbl); a.appendChild(grp); searchResults.appendChild(a);
            });
        }
        searchResults.hidden = false;
        searchInput.setAttribute('aria-expanded', 'true');
    }
    if (searchInput && searchResults) {
        searchInput.addEventListener('focus', () => { closeAllNavbarMenus('search'); renderSearchMatches(searchInput.value); });
        searchInput.addEventListener('input', () => renderSearchMatches(searchInput.value));
        searchInput.addEventListener('keydown', (e) => {
            const items = Array.from(searchResults.querySelectorAll('.erp-search-result-item'));
            if (e.key === 'ArrowDown' && items.length) { e.preventDefault(); searchActiveIndex = (searchActiveIndex + 1) % items.length; items.forEach((el, idx) => el.classList.toggle('is-active', idx === searchActiveIndex)); }
            else if (e.key === 'ArrowUp' && items.length) { e.preventDefault(); searchActiveIndex = (searchActiveIndex - 1 + items.length) % items.length; items.forEach((el, idx) => el.classList.toggle('is-active', idx === searchActiveIndex)); }
            else if (e.key === 'Enter' && searchActiveIndex >= 0 && items[searchActiveIndex]) { e.preventDefault(); window.location.href = items[searchActiveIndex].href; }
            else if (e.key === 'Escape') { closeAllNavbarMenus(); searchInput.blur(); }
        });
    }
    if (mobileSearchToggle && searchWrap && searchInput) {
        mobileSearchToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            const willOpen = !searchWrap.classList.contains('search-open');
            closeAllNavbarMenus('search');
            searchWrap.classList.toggle('search-open', willOpen);
            mobileSearchToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            if (willOpen) { renderSearchMatches(searchInput.value); setTimeout(() => searchInput.focus(), 20); }
        });
    }
    document.addEventListener('click', (e) => {
        if (e.target instanceof Element && !e.target.closest('#notifMenuWrap') && !e.target.closest('#userMenuWrap') && !e.target.closest('#erpNavSearchWrap')) {
            closeAllNavbarMenus();
        }
    });
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            if (!searchInput) return;
            e.preventDefault(); closeAllNavbarMenus('search');
            if (searchWrap && window.innerWidth <= 680) { searchWrap.classList.add('search-open'); if (mobileSearchToggle) mobileSearchToggle.setAttribute('aria-expanded', 'true'); }
            renderSearchMatches(searchInput.value); searchInput.focus(); searchInput.select();
        } else if (e.key === 'Escape') {
            closeAllNavbarMenus();
            if (sidebar && sidebar.classList.contains('open')) closeMobileMenu(true);
        }
    });

    const modal = document.getElementById('erpConfirmModal');
    const modalTitle = document.getElementById('erpConfirmTitle');
    const modalMsg = document.getElementById('erpConfirmMessage');
    const btnCancel = document.getElementById('erpConfirmCancel');
    const btnConfirm = document.getElementById('erpConfirmSubmit');
    let pendingAction = null, lastFocused = null;
    function openConfirmModal(t, m, btn, cb) { lastFocused = document.activeElement; modalTitle.textContent = t || 'Confirm Action'; modalMsg.textContent = m || 'Proceed?'; btnConfirm.textContent = btn || 'Confirm'; pendingAction = cb; modal.classList.add('open'); btnConfirm.focus(); }
    function closeConfirmModal() { modal.classList.remove('open'); pendingAction = null; if (lastFocused && lastFocused.focus) lastFocused.focus(); }
    if (modal && btnCancel && btnConfirm) {
        btnCancel.addEventListener('click', closeConfirmModal);
        btnConfirm.addEventListener('click', () => { const a = pendingAction; closeConfirmModal(); if (typeof a === 'function') a(); });
        modal.addEventListener('click', (e) => { if (e.target === modal) closeConfirmModal(); });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && modal.classList.contains('open')) closeConfirmModal(); });
        document.addEventListener('submit', (e) => {
            const f = e.target; if (!(f instanceof HTMLFormElement)) return;
            const msg = f.getAttribute('data-confirm'); if (!msg || f.dataset.confirmed === '1') return;
            e.preventDefault(); openConfirmModal(f.getAttribute('data-confirm-title'), msg, f.getAttribute('data-confirm-btn'), () => { f.dataset.confirmed = '1'; f.submit(); });
        });
        document.addEventListener('click', (e) => {
            const link = e.target.closest('a[data-confirm]'); if (!link) return;
            e.preventDefault(); openConfirmModal(link.getAttribute('data-confirm-title'), link.getAttribute('data-confirm'), link.getAttribute('data-confirm-btn'), () => { window.location.href = link.href; });
        });
    }

    document.querySelectorAll('form[data-unsaved-guard]').forEach((form) => {
        let dirty = false, submitting = false;
        form.addEventListener('input', () => { dirty = true; });
        form.addEventListener('change', () => { dirty = true; });
        form.addEventListener('submit', () => { submitting = true; });
        window.addEventListener('beforeunload', (e) => { if (dirty && !submitting) { e.preventDefault(); e.returnValue = ''; } });
    });

    const themeToggleBtn = document.getElementById('themeToggleBtn');
    const themeToggleLabel = document.getElementById('themeToggleLabel');
    function syncThemeButton(theme) {
        if (!themeToggleBtn) return;
        const isDark = theme === 'dark';
        themeToggleBtn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
        themeToggleBtn.setAttribute('title', isDark ? 'Switch to Light theme' : 'Switch to Dark theme');
        themeToggleBtn.setAttribute('aria-label', isDark ? 'Switch to Light theme' : 'Switch to Dark theme');
        if (themeToggleLabel) themeToggleLabel.textContent = isDark ? 'Light' : 'Dark';
    }
    syncThemeButton(document.documentElement.getAttribute('data-theme') || 'light');
    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', () => {
            const current = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            const next = current === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            localStorage.setItem('dbsis_theme', next);
            syncThemeButton(next);
        });
    }
})();
</script>
</body>
</html>
