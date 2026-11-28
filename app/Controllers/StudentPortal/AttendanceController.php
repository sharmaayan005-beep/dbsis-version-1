<?php

namespace App\Controllers\StudentPortal;

class AttendanceController extends PortalBaseController
{
    public function index()
    {
        $student = $this->student();
        $stuId = (int)$student['id'];
        $semFilter = (int)($this->request->getGet('sem') ?: $student['current_semester']);

        $params = [$stuId];
        $semWhere = '';
        if ($semFilter > 0) {
            $semWhere = ' AND sess.semester = ?';
            $params[] = $semFilter;
        }

        $subjectRows = $this->db->query("
            SELECT s.subject_code, s.subject_name, sess.semester,
                   COUNT(ar.id) AS total_classes,
                   SUM(CASE WHEN ar.status IN ('Present', 'Late') THEN 1 ELSE 0 END) AS attended_classes,
                   SUM(CASE WHEN ar.status = 'Absent' THEN 1 ELSE 0 END) AS absent_classes
            FROM tbl_attendance_records ar
            INNER JOIN tbl_attendance_sessions sess ON ar.session_id = sess.id
            INNER JOIN tbl_subjects s ON sess.subject_id = s.id
            WHERE ar.student_id = ? $semWhere
            GROUP BY s.id, s.subject_code, s.subject_name, sess.semester
            ORDER BY sess.semester ASC, s.subject_code ASC
        ", $params)->getResultArray();

        $totClasses = 0; $totAttended = 0; $totAbsent = 0;
        foreach ($subjectRows as $sr) {
            $totClasses += (int)$sr['total_classes'];
            $totAttended += (int)$sr['attended_classes'];
            $totAbsent += (int)$sr['absent_classes'];
        }
        $overallPct = $totClasses > 0 ? round(($totAttended / $totClasses) * 100, 1) : 0.0;

        $logs = $this->db->query("
            SELECT ar.status, ar.remarks, sess.attendance_date, sess.semester, sess.topic, s.subject_code, s.subject_name
            FROM tbl_attendance_records ar
            INNER JOIN tbl_attendance_sessions sess ON ar.session_id = sess.id
            INNER JOIN tbl_subjects s ON sess.subject_id = s.id
            WHERE ar.student_id = ? $semWhere
            ORDER BY sess.attendance_date DESC, sess.id DESC LIMIT 40
        ", $params)->getResultArray();

        return view('student/attendance', [
            'pageTitle' => 'Attendance Status',
            'pageSubtitle' => 'Subject-wise attendance compliance and class log for ' . $student['fullname'] . '.',
            'pageActions' => '<a href="' . site_url('student') . '" class="erp-btn erp-btn-secondary">' . erpIcon('arrow-left', 14) . '<span>Portal Home</span></a>',
            'student' => $student,
            'semFilter' => $semFilter,
            'subjectRows' => $subjectRows,
            'totClasses' => $totClasses,
            'totAttended' => $totAttended,
            'totAbsent' => $totAbsent,
            'overallPct' => $overallPct,
            'logs' => $logs,
        ]);
    }
}
