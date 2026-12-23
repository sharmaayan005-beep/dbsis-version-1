<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->setDefaultNamespace('App\Controllers');
$routes->setDefaultController('DashboardController');
$routes->setDefaultMethod('index');
$routes->setAutoRoute(false);

// --- Public / Auth / Health ---
$routes->get('healthz', static fn() => service('response')->setStatusCode(200)->setBody('ok'));
$routes->get('login', 'AuthController::login');
$routes->post('login', 'AuthController::attemptLogin');
$routes->match(['GET', 'POST'], 'logout', 'AuthController::logout');
$routes->match(['GET', 'POST'], 'setup-admin', 'AuthController::setupAdmin');

// --- Dashboard, Profile & Notifications (authenticated) ---
$routes->get('/', 'DashboardController::index', ['filter' => 'auth']);
$routes->match(['GET', 'POST'], 'profile', 'ProfileController::index', ['filter' => 'auth']);
$routes->post('profile/password', 'ProfileController::updatePassword', ['filter' => 'auth']);
$routes->get('notifications', 'NotificationController::index', ['filter' => 'auth']);
$routes->post('notifications', 'NotificationController::handlePost', ['filter' => 'auth']);

// --- Users & Roles ---
$routes->group('users', ['filter' => ['auth', 'permission:users.manage']], static function ($routes) {
    $routes->get('/', 'UserController::index');
    $routes->match(['GET', 'POST'], 'add', 'UserController::add');
    $routes->match(['GET', 'POST'], 'edit/(:num)', 'UserController::edit/$1');
    $routes->get('view/(:num)', 'UserController::view/$1');
    $routes->post('toggle-status', 'UserController::toggleStatus');
    $routes->post('delete', 'UserController::delete');
});

$routes->group('roles', ['filter' => ['auth', 'permission:roles.manage|permissions.manage']], static function ($routes) {
    $routes->get('/', 'RoleController::index');
    $routes->match(['GET', 'POST'], 'add', 'RoleController::add');
    $routes->match(['GET', 'POST'], 'edit/(:num)', 'RoleController::edit/$1');
    $routes->match(['GET', 'POST'], 'permissions/(:num)', 'RoleController::permissions/$1');
    $routes->post('delete', 'RoleController::delete');
});

// --- Departments ---
$routes->group('department', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'DepartmentController::index', ['filter' => 'permission:department.view']);
    $routes->match(['GET', 'POST'], 'add', 'DepartmentController::add', ['filter' => 'permission:department.create']);
    $routes->match(['GET', 'POST'], 'edit/(:num)', 'DepartmentController::edit/$1', ['filter' => 'permission:department.edit']);
    $routes->match(['GET', 'POST'], 'view/(:num)', 'DepartmentController::view/$1', ['filter' => 'permission:department.view']);
    $routes->post('delete', 'DepartmentController::delete', ['filter' => 'permission:department.delete']);
});

// --- Courses ---
$routes->group('course', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'CourseController::index', ['filter' => 'permission:course.view']);
    $routes->match(['GET', 'POST'], 'add', 'CourseController::add', ['filter' => 'permission:course.create']);
    $routes->match(['GET', 'POST'], 'edit/(:num)', 'CourseController::edit/$1', ['filter' => 'permission:course.edit']);
    $routes->get('view/(:num)', 'CourseController::view/$1', ['filter' => 'permission:course.view']);
    $routes->post('delete', 'CourseController::delete', ['filter' => 'permission:course.delete']);
});

// --- Faculty ---
$routes->group('faculty', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'FacultyController::index', ['filter' => 'permission:faculty.view']);
    $routes->match(['GET', 'POST'], 'registration', 'FacultyController::register', ['filter' => 'permission:faculty.create']);
    $routes->match(['GET', 'POST'], 'edit/(:num)', 'FacultyController::edit/$1', ['filter' => 'permission:faculty.edit']);
    $routes->get('view/(:num)', 'FacultyController::view/$1', ['filter' => 'permission:faculty.view']);
    $routes->post('delete', 'FacultyController::delete', ['filter' => 'permission:faculty.delete']);
});

// --- Students & Bulk Semester Excel Export ---
$routes->group('students', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'StudentController::index', ['filter' => 'permission:student.view']);
    $routes->match(['GET', 'POST'], 'add', 'StudentController::add', ['filter' => 'permission:student.create']);
    $routes->match(['GET', 'POST'], 'edit/(:num)', 'StudentController::edit/$1', ['filter' => 'permission:student.edit']);
    $routes->get('profile/(:num)', 'StudentController::profile/$1', ['filter' => 'permission:student.view']);
    $routes->get('semester-report', 'StudentController::semesterReport', ['filter' => 'permission:student.view|reports.view']);
    $routes->get('export-excel', 'StudentController::exportExcel', ['filter' => 'permission:student.view|reports.view']);
    $routes->post('delete', 'StudentController::delete', ['filter' => 'permission:student.delete']);
});

// --- Subjects ---
$routes->group('subjects', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'SubjectController::index', ['filter' => 'permission:subject.view']);
    $routes->post('/', 'SubjectController::index', ['filter' => 'permission:subject.manage']);
    $routes->match(['GET', 'POST'], 'add', 'SubjectController::add', ['filter' => 'permission:subject.manage']);
    $routes->match(['GET', 'POST'], 'edit/(:num)', 'SubjectController::edit/$1', ['filter' => 'permission:subject.manage']);
    $routes->post('delete', 'SubjectController::delete', ['filter' => 'permission:subject.manage']);
});

// --- Timetable ---
$routes->group('timetable', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'TimetableController::index', ['filter' => 'permission:timetable.view']);
    $routes->match(['GET', 'POST'], 'add', 'TimetableController::add', ['filter' => 'permission:timetable.manage']);
    $routes->match(['GET', 'POST'], 'edit/(:num)', 'TimetableController::edit/$1', ['filter' => 'permission:timetable.manage']);
    $routes->post('delete', 'TimetableController::delete', ['filter' => 'permission:timetable.manage']);
});

// --- Attendance ---
$routes->group('attendance', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'AttendanceController::index', ['filter' => 'permission:attendance.view']);
    $routes->match(['GET', 'POST'], 'mark', 'AttendanceController::mark', ['filter' => 'permission:attendance.manage']);
    $routes->get('view/(:num)', 'AttendanceController::view/$1', ['filter' => 'permission:attendance.view']);
    $routes->get('report', 'AttendanceController::report', ['filter' => 'permission:attendance.view']);
    $routes->post('delete', 'AttendanceController::delete', ['filter' => 'permission:attendance.manage']);
});

// --- Examinations, Online Tests & Exam Forms ---
$routes->group('examination', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'ExaminationController::index', ['filter' => 'permission:exam.view']);
    $routes->match(['GET', 'POST'], 'add', 'ExaminationController::add', ['filter' => 'permission:exam.manage']);
    $routes->match(['GET', 'POST'], 'edit/(:num)', 'ExaminationController::edit/$1', ['filter' => 'permission:exam.manage']);
    $routes->get('view/(:num)', 'ExaminationController::view/$1', ['filter' => 'permission:exam.view']);
    $routes->post('view/(:num)', 'ExaminationController::view/$1', ['filter' => 'permission:exam.manage']);
    $routes->match(['GET', 'POST'], 'marks', 'ExaminationController::marks', ['filter' => 'permission:exam.manage']);
    $routes->get('results', 'ExaminationController::results', ['filter' => 'permission:exam.view']);
    $routes->get('online-tests', 'ExaminationController::onlineTests', ['filter' => 'permission:exam.view']);
    $routes->post('online-tests', 'ExaminationController::onlineTests', ['filter' => 'permission:exam.manage']);
    $routes->get('exam-forms', 'ExaminationController::examForms', ['filter' => 'permission:exam.view']);
    $routes->post('exam-forms', 'ExaminationController::examForms', ['filter' => 'permission:exam.manage']);
    $routes->post('delete', 'ExaminationController::delete', ['filter' => 'permission:exam.manage']);
});

// --- Fees & Finance ---
$routes->group('fees', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'FeeController::index', ['filter' => 'permission:fees.view']);
    $routes->get('structures', 'FeeController::structures', ['filter' => 'permission:fees.view']);
    $routes->post('structures', 'FeeController::structures', ['filter' => 'permission:fees.manage']);
    $routes->match(['GET', 'POST'], 'structure-edit/(:num)', 'FeeController::structureEdit/$1', ['filter' => 'permission:fees.manage']);
    $routes->post('structure-delete', 'FeeController::structureDelete', ['filter' => 'permission:fees.manage']);
    $routes->match(['GET', 'POST'], 'assign', 'FeeController::assign', ['filter' => 'permission:fees.manage']);
    $routes->match(['GET', 'POST'], 'invoice-edit/(:num)', 'FeeController::invoiceEdit/$1', ['filter' => 'permission:fees.manage']);
    $routes->get('dues', 'FeeController::dues', ['filter' => 'permission:fees.view']);
    $routes->match(['GET', 'POST'], 'collect', 'FeeController::collect', ['filter' => 'permission:fees.manage']);
    $routes->get('receipts', 'FeeController::receipts', ['filter' => 'permission:fees.view']);
    $routes->get('receipt', 'FeeController::receipt', ['filter' => 'permission:fees.view']);
    $routes->get('receipt/(:num)', 'FeeController::receipt/$1', ['filter' => 'permission:fees.view']);
});

// --- Library ---
$routes->group('library', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'LibraryController::index', ['filter' => 'permission:library.view']);
    $routes->match(['GET', 'POST'], 'book-form', 'LibraryController::bookForm', ['filter' => 'permission:library.manage']);
    $routes->match(['GET', 'POST'], 'book-form/(:num)', 'LibraryController::bookForm/$1', ['filter' => 'permission:library.manage']);
    $routes->get('issues', 'LibraryController::issues', ['filter' => 'permission:library.view']);
    $routes->match(['GET', 'POST'], 'issue', 'LibraryController::issue', ['filter' => 'permission:library.manage']);
    $routes->match(['GET', 'POST'], 'return/(:num)', 'LibraryController::returnBook/$1', ['filter' => 'permission:library.manage']);
});

// --- Notices ---
$routes->group('notices', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'NoticeController::index', ['filter' => 'permission:notices.view']);
    $routes->get('view/(:num)', 'NoticeController::view/$1', ['filter' => 'permission:notices.view']);
    $routes->match(['GET', 'POST'], 'manage', 'NoticeController::manage', ['filter' => 'permission:notices.manage']);
    $routes->match(['GET', 'POST'], 'manage/(:num)', 'NoticeController::manage/$1', ['filter' => 'permission:notices.manage']);
    $routes->post('delete', 'NoticeController::delete', ['filter' => 'permission:notices.manage']);
});

// --- Reports & CSV Exports ---
$routes->group('reports', ['filter' => ['auth', 'permission:reports.view']], static function ($routes) {
    $routes->get('/', 'ReportController::index');
    $routes->get('export', 'ReportController::export');
});

// --- Student Self-Service Portal ---
$routes->group('student', ['namespace' => 'App\Controllers\StudentPortal', 'filter' => ['auth', 'student']], static function ($routes) {
    $routes->get('/', 'PortalController::index');
    $routes->get('attendance', 'AttendanceController::index');
    $routes->get('fees', 'FeeController::index');
    $routes->match(['GET', 'POST'], 'pay-fee', 'FeeController::pay');
    $routes->get('receipt', 'FeeController::receipt');
    $routes->get('receipt/(:num)', 'FeeController::receipt/$1');
    $routes->get('timetable', 'TimetableController::index');
    $routes->get('tests', 'TestController::index');
    $routes->match(['GET', 'POST'], 'take-test', 'TestController::take');
    $routes->match(['GET', 'POST'], 'take-test/(:num)', 'TestController::take/$1');
    $routes->match(['GET', 'POST'], 'exam-form', 'ExamController::examForm');
    $routes->get('admit-card', 'ExamController::admitCard');
    $routes->get('results', 'ResultController::index');
    $routes->get('notices', 'NoticeController::index');
});

// --- Legacy .php Compatibility Aliases (GET redirects preserving query string / IDs) ---
$legacyRedirect = static function (string $target) {
    return static function () use ($target) {
        $qs = $_SERVER['QUERY_STRING'] ?? '';
        $id = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
        $url = $target;
        if ($id > 0 && str_contains($url, '{id}')) {
            $url = str_replace('{id}', (string)$id, $url);
            $params = $_GET;
            unset($params['id']);
            $qs = http_build_query($params);
        }
        return redirect()->to(site_url($url) . ($qs !== '' ? '?' . $qs : ''));
    };
};

$routes->get('index.php', $legacyRedirect('/'));
$routes->get('login.php', $legacyRedirect('login'));
$routes->get('logout.php', $legacyRedirect('logout'));
$routes->get('setup-admin.php', $legacyRedirect('setup-admin'));
$routes->get('notifications/index.php', $legacyRedirect('notifications'));
$routes->get('users/index.php', $legacyRedirect('users'));
$routes->get('users/add.php', $legacyRedirect('users/add'));
$routes->get('users/edit.php', $legacyRedirect('users/edit/{id}'));
$routes->get('users/view.php', $legacyRedirect('users/view/{id}'));
$routes->get('roles/index.php', $legacyRedirect('roles'));
$routes->get('roles/add.php', $legacyRedirect('roles/add'));
$routes->get('roles/edit.php', $legacyRedirect('roles/edit/{id}'));
$routes->get('roles/permissions.php', $legacyRedirect('roles/permissions/{id}'));
$routes->get('department/list.php', $legacyRedirect('department'));
$routes->get('department/add.php', $legacyRedirect('department/add'));
$routes->get('department/edit.php', $legacyRedirect('department/edit/{id}'));
$routes->get('department/view.php', $legacyRedirect('department/view/{id}'));
$routes->get('course/list.php', $legacyRedirect('course'));
$routes->get('course/add.php', $legacyRedirect('course/add'));
$routes->get('course/edit.php', $legacyRedirect('course/edit/{id}'));
$routes->get('course/view.php', $legacyRedirect('course/view/{id}'));
$routes->get('faculty/list.php', $legacyRedirect('faculty'));
$routes->get('faculty/registration.php', $legacyRedirect('faculty/registration'));
$routes->get('faculty/edit.php', $legacyRedirect('faculty/edit/{id}'));
$routes->get('faculty/view.php', $legacyRedirect('faculty/view/{id}'));
$routes->get('students/list.php', $legacyRedirect('students'));
$routes->get('students/add.php', $legacyRedirect('students/add'));
$routes->get('students/edit.php', $legacyRedirect('students/edit/{id}'));
$routes->get('students/profile.php', $legacyRedirect('students/profile/{id}'));
$routes->get('students/semester-report.php', $legacyRedirect('students/semester-report'));
$routes->get('students/export-excel.php', $legacyRedirect('students/export-excel'));
$routes->get('subjects/list.php', $legacyRedirect('subjects'));
$routes->get('subjects/add.php', $legacyRedirect('subjects/add'));
$routes->get('subjects/edit.php', $legacyRedirect('subjects/edit/{id}'));
$routes->get('timetable/index.php', $legacyRedirect('timetable'));
$routes->get('timetable/add.php', $legacyRedirect('timetable/add'));
$routes->get('timetable/edit.php', $legacyRedirect('timetable/edit/{id}'));
$routes->get('attendance/index.php', $legacyRedirect('attendance'));
$routes->get('attendance/mark.php', $legacyRedirect('attendance/mark'));
$routes->get('attendance/view.php', $legacyRedirect('attendance/view/{id}'));
$routes->get('attendance/report.php', $legacyRedirect('attendance/report'));
$routes->get('examination/index.php', $legacyRedirect('examination'));
$routes->get('examination/add.php', $legacyRedirect('examination/add'));
$routes->get('examination/edit.php', $legacyRedirect('examination/edit/{id}'));
$routes->get('examination/view.php', $legacyRedirect('examination/view/{id}'));
$routes->get('examination/marks.php', $legacyRedirect('examination/marks'));
$routes->get('examination/results.php', $legacyRedirect('examination/results'));
$routes->get('examination/online-tests.php', $legacyRedirect('examination/online-tests'));
$routes->get('examination/exam-forms.php', $legacyRedirect('examination/exam-forms'));
$routes->get('fees/index.php', $legacyRedirect('fees'));
$routes->get('fees/structures.php', $legacyRedirect('fees/structures'));
$routes->get('fees/structure-edit.php', $legacyRedirect('fees/structure-edit/{id}'));
$routes->get('fees/assign.php', $legacyRedirect('fees/assign'));
$routes->get('fees/invoice-edit.php', $legacyRedirect('fees/invoice-edit/{id}'));
$routes->get('fees/dues.php', $legacyRedirect('fees/dues'));
$routes->get('fees/collect.php', $legacyRedirect('fees/collect'));
$routes->get('fees/receipts.php', $legacyRedirect('fees/receipts'));
$routes->get('fees/receipt.php', $legacyRedirect('fees/receipt'));
$routes->get('library/index.php', $legacyRedirect('library'));
$routes->get('library/book-form.php', $legacyRedirect('library/book-form'));
$routes->get('library/issues.php', $legacyRedirect('library/issues'));
$routes->get('library/issue.php', $legacyRedirect('library/issue'));
$routes->get('library/return.php', $legacyRedirect('library/return/{id}'));
$routes->get('notices/index.php', $legacyRedirect('notices'));
$routes->get('notices/view.php', $legacyRedirect('notices/view/{id}'));
$routes->get('notices/manage.php', $legacyRedirect('notices/manage'));
$routes->get('reports/index.php', $legacyRedirect('reports'));
$routes->get('reports/export.php', $legacyRedirect('reports/export'));
$routes->get('student/index.php', $legacyRedirect('student'));
$routes->get('student/attendance.php', $legacyRedirect('student/attendance'));
$routes->get('student/fees.php', $legacyRedirect('student/fees'));
$routes->get('student/pay-fee.php', $legacyRedirect('student/pay-fee'));
$routes->get('student/receipt.php', $legacyRedirect('student/receipt'));
$routes->get('student/timetable.php', $legacyRedirect('student/timetable'));
$routes->get('student/tests.php', $legacyRedirect('student/tests'));
$routes->get('student/take-test.php', $legacyRedirect('student/take-test'));
$routes->get('student/exam-form.php', $legacyRedirect('student/exam-form'));
$routes->get('student/admit-card.php', $legacyRedirect('student/admit-card'));
$routes->get('student/results.php', $legacyRedirect('student/results'));
$routes->get('student/notices.php', $legacyRedirect('student/notices'));
