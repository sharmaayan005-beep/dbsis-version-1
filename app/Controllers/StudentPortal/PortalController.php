<?php

namespace App\Controllers\StudentPortal;

class PortalController extends PortalBaseController
{
    public function index()
    {
        $student = $this->student();
        $stuId = (int)$student['id'];
        $courseId = (int)$student['course_id'];
        $sem = (int)$student['current_semester'];
        $deptId = (int)$student['department_id'];

        $attRow = $this->db->query("
            SELECT COUNT(*) AS total_classes,
                   SUM(CASE WHEN ar.status IN ('Present', 'Late') THEN 1 ELSE 0 END) AS attended_classes
            FROM tbl_attendance_records ar
            INNER JOIN tbl_attendance_sessions sess ON ar.session_id = sess.id
            WHERE ar.student_id = ? AND sess.semester = ?
        ", [$stuId, $sem])->getRowArray() ?: ['total_classes' => 0, 'attended_classes' => 0];
        $attTotal = (int)$attRow['total_classes'];
        $attPres = (int)$attRow['attended_classes'];
        $attPct = $attTotal > 0 ? round(($attPres / $attTotal) * 100, 1) : null;

        $feeRow = $this->db->query("
            SELECT
                COALESCE(SUM(CASE WHEN status NOT IN ('Waived', 'Cancelled') THEN net_amount ELSE 0 END), 0) AS total_billed,
                COALESCE(SUM(CASE WHEN status NOT IN ('Waived', 'Cancelled') THEN paid_amount ELSE 0 END), 0) AS total_paid,
                COALESCE(SUM(CASE WHEN status IN ('Pending', 'Partial') AND net_amount > paid_amount THEN (net_amount - paid_amount) ELSE 0 END), 0) AS balance_due
            FROM tbl_student_fees WHERE student_id = ?
        ", [$stuId])->getRowArray() ?: ['total_billed' => 0, 'total_paid' => 0, 'balance_due' => 0];

        $todayDay = date('l');
        $ttCount = (int)$this->db->table('tbl_timetable')->where(['course_id' => $courseId, 'semester' => $sem])->countAllResults();
        $todayClasses = $this->db->table('tbl_timetable t')
            ->select('t.*, s.subject_code, s.subject_name, f.fullname AS faculty_name')
            ->join('tbl_subjects s', 't.subject_id = s.id')
            ->join('tbl_faculty f', 't.faculty_id = f.id', 'left')
            ->where(['t.course_id' => $courseId, 't.semester' => $sem, 't.day_of_week' => $todayDay])
            ->orderBy('t.start_time', 'ASC')->get()->getResultArray();

        $otRow = $this->db->query("
            SELECT COUNT(*) AS published_count,
                   SUM(CASE WHEN a.id IS NOT NULL THEN 1 ELSE 0 END) AS attempted_count
            FROM tbl_online_tests t
            LEFT JOIN tbl_online_test_attempts a ON a.test_id = t.id AND a.student_id = ?
            WHERE t.course_id = ? AND t.semester = ? AND t.status = 'Published'
        ", [$stuId, $courseId, $sem])->getRowArray() ?: ['published_count' => 0, 'attempted_count' => 0];

        $notices = $this->db->query("
            SELECT id, notice_code, title, category, priority, publish_date, is_pinned
            FROM tbl_notices
            WHERE status = 'Published' AND publish_date <= CURDATE()
              AND (expiry_date IS NULL OR expiry_date >= CURDATE())
              AND (target_audience IN ('All', 'Students') OR (target_audience = 'Department' AND department_id = ?))
            ORDER BY is_pinned DESC, publish_date DESC, id DESC LIMIT 4
        ", [$deptId])->getResultArray();

        $exams = $this->db->query("
            SELECT e.id, e.exam_name, e.exam_type, e.start_date, e.end_date, e.status,
                   ef.form_no, ef.status AS form_status
            FROM tbl_exams e
            LEFT JOIN tbl_exam_forms ef ON ef.exam_id = e.id AND ef.student_id = ?
            WHERE e.course_id = ? AND e.semester = ?
            ORDER BY e.start_date DESC, e.id DESC LIMIT 4
        ", [$stuId, $courseId, $sem])->getResultArray();

        $pageActions = (float)$feeRow['balance_due'] > 0
            ? '<a href="' . site_url('student/pay-fee') . '" class="erp-btn erp-btn-success">' . erpIcon('credit-card', 14) . '<span>Pay Fee Dues</span></a>'
            : '<a href="' . site_url('student/admit-card') . '" class="erp-btn erp-btn-secondary">' . erpIcon('award', 14) . '<span>Admit Card</span></a>';

        return view('student/index', [
            'pageTitle' => 'Student Portal',
            'pageSubtitle' => $student['admission_no'] . ' · ' . $student['coursename'] . ' (Semester ' . $sem . ')',
            'pageActions' => $pageActions,
            'student' => $student,
            'attTotal' => $attTotal,
            'attPres' => $attPres,
            'attPct' => $attPct,
            'feeRow' => $feeRow,
            'todayDay' => $todayDay,
            'ttCount' => $ttCount,
            'todayClasses' => $todayClasses,
            'otTotal' => (int)$otRow['published_count'],
            'otDone' => (int)$otRow['attempted_count'],
            'otPending' => max(0, (int)$otRow['published_count'] - (int)$otRow['attempted_count']),
            'notices' => $notices,
            'exams' => $exams,
        ]);
    }
}
