<?php

namespace App\Controllers;

use App\Libraries\RbacService;

class DashboardController extends BaseController
{
    public function index()
    {
        if (RbacService::isStudentSession()) {
            return redirect()->to(site_url('student'));
        }

        $isDashboardFull = has_permission('dashboard.view');
        $canViewDepts = $isDashboardFull || has_permission('department.view');
        $canViewCourses = $isDashboardFull || has_permission('course.view');
        $canViewFaculty = $isDashboardFull || has_permission('faculty.view');
        $canViewStudents = $isDashboardFull || has_permission('student.view');
        $canViewSubjects = $isDashboardFull || has_permission('subject.view');
        $canViewAttendance = $isDashboardFull || has_permission('attendance.view');
        $canViewExams = $isDashboardFull || has_permission('exam.view');
        $canViewFees = has_permission('fees.view');
        $canViewLibrary = has_permission('library.view');
        $canViewNotices = has_permission('notices.view');
        $canViewReports = has_permission('reports.view');
        $canViewAccess = $isDashboardFull || has_permission('users.manage') || has_permission('roles.manage') || has_permission('permissions.manage');

        $data = [
            'pageTitle' => 'Dashboard',
            'pageSubtitle' => 'Operational overview across departments, courses, faculty, and access control.',
            'canViewDepts' => $canViewDepts,
            'canViewCourses' => $canViewCourses,
            'canViewFaculty' => $canViewFaculty,
            'canViewStudents' => $canViewStudents,
            'canViewSubjects' => $canViewSubjects,
            'canViewAttendance' => $canViewAttendance,
            'canViewExams' => $canViewExams,
            'canViewFees' => $canViewFees,
            'canViewLibrary' => $canViewLibrary,
            'canViewNotices' => $canViewNotices,
            'canViewReports' => $canViewReports,
            'canViewAccess' => $canViewAccess,
            'departments' => 0, 'activeDepartments' => 0, 'recentDepartments' => [],
            'courses' => 0, 'activeCourses' => 0, 'recentCourses' => [],
            'faculty' => 0, 'students' => 0, 'activeStudents' => 0, 'recentStudents' => [],
            'subjectsCount' => 0, 'attPct' => 0.0, 'attTotal' => 0, 'examsCount' => 0,
            'feesCollected' => 0.0, 'feesPending' => 0.0,
            'booksCount' => 0, 'issuedBooksCount' => 0, 'recentNotices' => [],
            'totalUsers' => 0, 'activeUsers' => 0, 'admins' => 0, 'totalRoles' => 0,
            'isLimitedUser' => !($canViewDepts || $canViewCourses || $canViewFaculty || $canViewStudents || $canViewFees || $canViewLibrary || $canViewNotices || $canViewAccess),
        ];

        if ($canViewDepts) {
            $ds = $this->db->query("SELECT COUNT(*) AS total, SUM(CASE WHEN status='Active' THEN 1 ELSE 0 END) AS active_count FROM tbl_department")->getRowArray();
            $data['departments'] = (int)($ds['total'] ?? 0);
            $data['activeDepartments'] = (int)($ds['active_count'] ?? 0);
            $data['recentDepartments'] = $this->db->table('tbl_department')->select('id, departmentname, location, status')->orderBy('id', 'DESC')->limit(5)->get()->getResultArray();
        }
        if ($canViewCourses) {
            $cs = $this->db->query("SELECT COUNT(*) AS total, SUM(CASE WHEN status='Active' THEN 1 ELSE 0 END) AS active_count FROM tbl_course")->getRowArray();
            $data['courses'] = (int)($cs['total'] ?? 0);
            $data['activeCourses'] = (int)($cs['active_count'] ?? 0);
            $data['recentCourses'] = $this->db->table('tbl_course c')->select('c.id, c.coursename, c.duration, c.fee, c.status, d.departmentname')->join('tbl_department d', 'c.departmentid = d.id', 'left')->orderBy('c.id', 'DESC')->limit(5)->get()->getResultArray();
        }
        if ($canViewFaculty) {
            $data['faculty'] = (int)$this->db->table('tbl_faculty')->countAllResults();
        }
        if ($canViewStudents) {
            $ss = $this->db->query("SELECT COUNT(*) AS total, SUM(CASE WHEN status='Active' THEN 1 ELSE 0 END) AS active_count FROM tbl_students")->getRowArray();
            $data['students'] = (int)($ss['total'] ?? 0);
            $data['activeStudents'] = (int)($ss['active_count'] ?? 0);
            $data['recentStudents'] = $this->db->table('tbl_students s')->select('s.id, s.admission_no, s.fullname, s.current_semester, s.status, c.coursename')->join('tbl_course c', 's.course_id = c.id')->orderBy('s.id', 'DESC')->limit(5)->get()->getResultArray();
        }
        if ($canViewSubjects) {
            $data['subjectsCount'] = (int)$this->db->table('tbl_subjects')->countAllResults();
        }
        if ($canViewAttendance) {
            $ar = $this->db->query("SELECT COUNT(*) AS total, SUM(CASE WHEN status IN ('Present','Late') THEN 1 ELSE 0 END) AS att FROM tbl_attendance_records")->getRowArray();
            $data['attTotal'] = (int)($ar['total'] ?? 0);
            $data['attPct'] = $data['attTotal'] > 0 ? round(((int)$ar['att'] / $data['attTotal']) * 100, 1) : 0.0;
        }
        if ($canViewExams) {
            $data['examsCount'] = (int)$this->db->table('tbl_exams')->countAllResults();
        }
        if ($canViewFees) {
            $fr = $this->db->query("
                SELECT
                    COALESCE(SUM(CASE WHEN status NOT IN ('Waived','Cancelled') THEN paid_amount ELSE 0 END), 0) AS collected,
                    COALESCE(SUM(CASE WHEN status IN ('Pending','Partial') AND net_amount > paid_amount THEN (net_amount - paid_amount) ELSE 0 END), 0) AS pending
                FROM tbl_student_fees
            ")->getRowArray();
            $data['feesCollected'] = (float)($fr['collected'] ?? 0);
            $data['feesPending'] = (float)($fr['pending'] ?? 0);
        }
        if ($canViewLibrary) {
            $data['booksCount'] = (int)$this->db->table('tbl_library_books')->countAllResults();
            $data['issuedBooksCount'] = (int)$this->db->table('tbl_library_issues')->where('status', 'Issued')->countAllResults();
        }
        if ($canViewNotices) {
            $data['recentNotices'] = $this->db->table('tbl_notices')
                ->where('status', 'Published')
                ->where('publish_date <= CURDATE()', null, false)
                ->groupStart()->where('expiry_date IS NULL', null, false)->orWhere('expiry_date >= CURDATE()', null, false)->groupEnd()
                ->orderBy('is_pinned', 'DESC')->orderBy('publish_date', 'DESC')->limit(5)->get()->getResultArray();
        }
        if ($canViewAccess) {
            $us = $this->db->query("SELECT COUNT(*) AS total, SUM(CASE WHEN status=1 THEN 1 ELSE 0 END) AS active_count FROM tbl_users")->getRowArray();
            $data['totalUsers'] = (int)($us['total'] ?? 0);
            $data['activeUsers'] = (int)($us['active_count'] ?? 0);
            $data['admins'] = (int)$this->db->table('tbl_admin')->countAllResults();
            $data['totalRoles'] = (int)$this->db->table('tbl_roles')->countAllResults();
        }

        return view('dashboard/index', $data);
    }
}
