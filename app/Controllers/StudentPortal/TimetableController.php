<?php

namespace App\Controllers\StudentPortal;

class TimetableController extends PortalBaseController
{
    public function index()
    {
        $student = $this->student();
        $courseId = (int)$student['course_id'];
        $sem = (int)$student['current_semester'];
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        $dayFilter = trim((string)$this->request->getGet('day_of_week'));

        $b = $this->db->table('tbl_timetable t')
            ->select('t.*, s.subject_code, s.subject_name, f.fullname AS faculty_name')
            ->join('tbl_subjects s', 't.subject_id = s.id')
            ->join('tbl_faculty f', 't.faculty_id = f.id', 'left')
            ->where(['t.course_id' => $courseId, 't.semester' => $sem]);
        if (in_array($dayFilter, $days, true)) $b->where('t.day_of_week', $dayFilter);

        $slots = $b->orderBy("FIELD(t.day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday')", '', false)->orderBy('t.start_time', 'ASC')->get()->getResultArray();
        $byDay = array_fill_keys($days, []);
        foreach ($slots as $sl) $byDay[$sl['day_of_week']][] = $sl;

        return view('student/timetable', [
            'pageTitle' => 'Class Timetable',
            'pageSubtitle' => $student['coursename'] . " · Semester {$sem} weekly lecture schedule.",
            'pageActions' => '<a href="' . site_url('student') . '" class="erp-btn erp-btn-secondary">' . erpIcon('arrow-left', 14) . '<span>Portal Home</span></a>',
            'days' => $days,
            'displayDays' => in_array($dayFilter, $days, true) ? [$dayFilter] : $days,
            'dayFilter' => $dayFilter,
            'byDay' => $byDay,
        ]);
    }
}
