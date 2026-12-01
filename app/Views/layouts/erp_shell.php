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

$mapCi4Url = static fn(string $rel): string => site_url(ltrim($rel, '/'));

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
    if (has_permission('student.view')) {
        $quickNavRoutes[] = ['label' => 'Students Directory', 'group' => 'Academics', 'url' => site_url('students'), 'keywords' => 'admissions enrollment'];
    }
    if (has_permission('student.view') || has_permission('reports.view')) {
        $quickNavRoutes[] = ['label' => 'Semester-Wise Data & Excel', 'group' => 'Academics', 'url' => site_url('students/semester-report'), 'keywords' => 'semester excel xlsx export enrolled student'];
    }
    if (has_permission('student.create')) {
        $quickNavRoutes[] = ['label' => 'Enroll Student', 'group' => 'Academics', 'url' => site_url('students/add'), 'keywords' => 'new admission'];
    }
    if (has_permission('department.view')) {
        $quickNavRoutes[] = ['label' => 'Departments', 'group' => 'Academics', 'url' => site_url('department'), 'keywords' => 'hod faculty'];
    }
    if (has_permission('course.view')) {
        $quickNavRoutes[] = ['label' => 'Courses', 'group' => 'Academics', 'url' => site_url('course'), 'keywords' => 'programs curriculum'];
    }
    if (has_permission('faculty.view')) {
        $quickNavRoutes[] = ['label' => 'Faculty Directory', 'group' => 'Academics', 'url' => site_url('faculty'), 'keywords' => 'teachers staff'];
    }
    if (has_permission('subject.view')) {
        $quickNavRoutes[] = ['label' => 'Subjects', 'group' => 'Examinations & Schedule', 'url' => site_url('subjects'), 'keywords' => 'syllabus credits'];
    }
    if (has_permission('timetable.view')) {
        $quickNavRoutes[] = ['label' => 'Timetable', 'group' => 'Examinations & Schedule', 'url' => site_url('timetable'), 'keywords' => 'schedule classes'];
    }
    if (has_permission('attendance.view')) {
        $quickNavRoutes[] = ['label' => 'Attendance Register', 'group' => 'Examinations & Schedule', 'url' => site_url('attendance'), 'keywords' => 'present absent report'];
    }
    if (has_permission('attendance.manage')) {
        $quickNavRoutes[] = ['label' => 'Mark Attendance', 'group' => 'Examinations & Schedule', 'url' => site_url('attendance/mark'), 'keywords' => 'take attendance'];
    }
    if (has_permission('exam.view')) {
        $quickNavRoutes[] = ['label' => 'Examinations & Marks', 'group' => 'Examinations & Schedule', 'url' => site_url('examination'), 'keywords' => 'results gradesheet'];
        $quickNavRoutes[] = ['label' => 'Online MCQ Tests', 'group' => 'Examinations & Schedule', 'url' => site_url('examination/online-tests'), 'keywords' => 'quiz online test student'];
        $quickNavRoutes[] = ['label' => 'Exam Forms & Admit Cards', 'group' => 'Examinations & Schedule', 'url' => site_url('examination/exam-forms'), 'keywords' => 'hall ticket clearance'];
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
        $quickNavRoutes[] = ['label' => 'Library Catalog', 'group' => 'Administration', 'url' => site_url('library'), 'keywords' => 'books isbn'];
        $quickNavRoutes[] = ['label' => 'Library Circulation', 'group' => 'Administration', 'url' => site_url('library/issues'), 'keywords' => 'issued overdue return'];
    }
    if (has_permission('library.manage')) {
        $quickNavRoutes[] = ['label' => 'Issue Library Book', 'group' => 'Administration', 'url' => site_url('library/issue'), 'keywords' => 'checkout borrow'];
    }
    if (has_permission('notices.view')) {
        $quickNavRoutes[] = ['label' => 'Campus Notice Board', 'group' => 'Administration', 'url' => site_url('notices'), 'keywords' => 'circulars announcements'];
    }
    if (has_permission('notices.manage')) {
        $quickNavRoutes[] = ['label' => 'Publish Notice', 'group' => 'Administration', 'url' => site_url('notices/manage'), 'keywords' => 'broadcast circular'];
    }
    if (has_permission('reports.view')) {
        $quickNavRoutes[] = ['label' => 'Executive Reports & CSV', 'group' => 'Administration', 'url' => site_url('reports'), 'keywords' => 'analytics export download'];
    }
    if ($canManageUsers) {
        $quickNavRoutes[] = ['label' => 'Manage Users', 'group' => 'Administration', 'url' => site_url('users'), 'keywords' => 'accounts staff'];
    }
    if ($canManageRoles) {
        $quickNavRoutes[] = ['label' => 'Roles & Permissions', 'group' => 'Administration', 'url' => site_url('roles'), 'keywords' => 'rbac security'];
    }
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

$this->setData([
    'isStudent' => $isStudent,
    'adminName' => $adminName,
    'adminEmail' => $adminEmail,
    'roleLabel' => $roleLabel,
    'adminInitial' => $adminInitial,
    'canManageUsers' => $canManageUsers,
    'canManageRoles' => $canManageRoles,
    'unreadNotificationsCount' => $unreadNotificationsCount,
    'recentNavbarNotifications' => $recentNavbarNotifications,
    'mapCi4Url' => $mapCi4Url,
    'isNavPrefix' => $isNavPrefix,
    'isExactPath' => $isExactPath,
    'flash' => $flash,
    'breadcrumbs' => $breadcrumbs,
]);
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
if (localStorage.getItem('dbsis_sidebar_collapsed') === '1' && window.innerWidth > 992) {
    document.body.classList.add('sidebar-collapsed');
}
</script>

<div class="erp-mobile-overlay" id="mobileOverlay"></div>

<div class="erp-shell">
    <?= $this->include('layouts/partials/sidebar') ?>

    <div class="erp-workspace">
        <?= $this->include('layouts/partials/topbar') ?>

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

            <?= $this->include('layouts/partials/flash') ?>

            <?= $this->renderSection('content') ?>
        </main>

        <footer class="erp-footer">
            <span>© <?= date('Y') ?> DBSIS College ERP Management System</span>
            <span>CodeIgniter 4 MVC Architecture</span>
        </footer>
    </div>
</div>

<?= $this->include('layouts/partials/modals') ?>

<script src="<?= base_url('js/erp.js?v=' . (int)(@filemtime(FCPATH . 'js/erp.js') ?: time())) ?>" defer></script>
</body>
</html>
