<?php

namespace App\Controllers\StudentPortal;

use App\Libraries\SemesterDatasetService;

class ResultController extends PortalBaseController
{
    public function index()
    {
        $student = $this->student();
        $stuId = (int)$student['id'];

        $results = $this->db->table('tbl_exam_results er')
            ->select('er.*, e.exam_name, e.exam_type, e.semester, e.academic_year, e.start_date, s.subject_code, s.subject_name, s.credits, COALESCE(es.max_marks, s.max_marks) AS max_marks')
            ->join('tbl_exams e', 'er.exam_id = e.id')
            ->join('tbl_subjects s', 'er.subject_id = s.id')
            ->join('tbl_exam_schedules es', 'es.exam_id = er.exam_id AND es.subject_id = er.subject_id', 'left')
            ->where('er.student_id', $stuId)
            ->orderBy('e.semester', 'DESC')->orderBy('e.start_date', 'DESC')->orderBy('s.subject_code', 'ASC')
            ->get()->getResultArray();

        $semSummary = [];
        foreach ($results as $r) {
            $sem = (int)$r['semester'];
            if (!isset($semSummary[$sem])) {
                $semSummary[$sem] = ['marks' => 0.0, 'max' => 0.0, 'cred' => 0.0, 'wgp' => 0.0, 'papers' => 0, 'passed' => 0];
            }
            $semSummary[$sem]['papers']++;
            if ($r['result_status'] === 'Pass') $semSummary[$sem]['passed']++;
            $semSummary[$sem]['marks'] += (float)$r['marks_obtained'];
            $semSummary[$sem]['max'] += (float)$r['max_marks'];
            $cr = max(0.0, (float)$r['credits']);
            $semSummary[$sem]['cred'] += $cr;
            $semSummary[$sem]['wgp'] += $cr * SemesterDatasetService::gradeToPoint((string)$r['grade']);
        }

        return view('student/results', [
            'pageTitle' => 'My Results & Gradesheet',
            'pageSubtitle' => 'Published marks, grades, and semester SGPA for ' . $student['fullname'] . '.',
            'pageActions' => '<a href="' . site_url('student') . '" class="erp-btn erp-btn-secondary no-print">' . erpIcon('arrow-left', 14) . '<span>Portal Home</span></a>'
                . '<button type="button" onclick="window.print()" class="erp-btn no-print">' . erpIcon('bar-chart', 15) . '<span>Print Marks</span></button>',
            'results' => $results,
            'semSummary' => $semSummary,
        ]);
    }
}
