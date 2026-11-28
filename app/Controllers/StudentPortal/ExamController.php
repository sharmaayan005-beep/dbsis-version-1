<?php

namespace App\Controllers\StudentPortal;

use App\Libraries\NotificationService;

class ExamController extends PortalBaseController
{
    public function examForm()
    {
        $student = $this->student();
        $stuId = (int)$student['id'];
        $courseId = (int)$student['course_id'];
        $sem = (int)$student['current_semester'];

        $pendingDue = round((float)$this->db->query("SELECT COALESCE(SUM(CASE WHEN status IN ('Pending','Partial') AND net_amount > paid_amount THEN (net_amount - paid_amount) ELSE 0 END),0) AS d FROM tbl_student_fees WHERE student_id = ? AND semester <= ?", [$stuId, $sem])->getRow()->d, 2);
        $feeCleared = $pendingDue <= 0.001 ? 1 : 0;

        $attRow = $this->db->query("SELECT COUNT(*) AS t, SUM(CASE WHEN ar.status IN ('Present','Late') THEN 1 ELSE 0 END) AS a FROM tbl_attendance_records ar INNER JOIN tbl_attendance_sessions sess ON ar.session_id = sess.id WHERE ar.student_id = ? AND sess.semester = ?", [$stuId, $sem])->getRowArray() ?? ['t' => 0, 'a' => 0];
        $attPct = ((int)$attRow['t'] > 0) ? round(((int)$attRow['a'] / (int)$attRow['t']) * 100, 1) : null;

        $error = '';
        if ($this->request->getMethod() === 'POST') {
            $postExamId = (int)$this->request->getPost('exam_id');
            $remarks = trim((string)$this->request->getPost('remarks'));
            $exRow = $this->db->table('tbl_exams')->where(['id' => $postExamId, 'course_id' => $courseId, 'semester' => $sem])->get()->getRowArray();

            if (!$exRow) {
                $error = 'Examination does not belong to your current course and semester.';
            } else {
                $existing = $this->db->table('tbl_exam_forms')->where(['exam_id' => $postExamId, 'student_id' => $stuId])->get()->getRowArray();
                if ($existing) {
                    $this->setFlash('info', "Exam form {$existing['form_no']} is already registered.");
                    return redirect()->to(site_url('student/admit-card?exam_id=' . $postExamId));
                }

                $nextSeq = ((int)$this->db->query("SELECT COALESCE(MAX(id),0) AS m FROM tbl_exam_forms")->getRow()->m) + 1;
                $formNo = sprintf('EF-%s-%04d', date('Y'), $nextSeq);
                $initStatus = $feeCleared ? 'Approved' : 'Submitted';

                $this->db->table('tbl_exam_forms')->insert([
                    'exam_id' => $postExamId,
                    'student_id' => $stuId,
                    'form_no' => $formNo,
                    'fee_cleared_snapshot' => $feeCleared,
                    'attendance_pct_snapshot' => $attPct,
                    'status' => $initStatus,
                    'remarks' => $remarks !== '' ? mb_substr($remarks, 0, 255) : null,
                ]);

                NotificationService::create([
                    'category' => 'Academic',
                    'title' => "Exam Form {$formNo} Submitted",
                    'message' => "Registered for {$exRow['exam_name']} (Status: {$initStatus}).",
                    'link_url' => "student/admit-card?exam_id={$postExamId}",
                    'target_type' => 'Student',
                    'target_user_id' => $stuId,
                    'dedupe_key' => "stu_ef_{$postExamId}_{$stuId}",
                    'created_by_name' => 'Exam Cell',
                ]);

                $this->setFlash('success', "Exam registration form {$formNo} submitted ({$initStatus}).");
                return redirect()->to(site_url('student/admit-card?exam_id=' . $postExamId));
            }
        }

        $exams = $this->db->query("
            SELECT e.*, ef.id AS form_id, ef.form_no, ef.status AS form_status, ef.submitted_at, ef.fee_cleared_snapshot, ef.attendance_pct_snapshot
            FROM tbl_exams e
            LEFT JOIN tbl_exam_forms ef ON ef.exam_id = e.id AND ef.student_id = ?
            WHERE e.course_id = ? AND e.semester = ?
            ORDER BY e.start_date DESC, e.id DESC
        ", [$stuId, $courseId, $sem])->getResultArray();

        return view('student/exam_form', [
            'pageTitle' => 'Exam Registration Form',
            'pageSubtitle' => 'Submit examination forms and verify fee and attendance eligibility.',
            'pageActions' => '<a href="' . site_url('student/admit-card') . '" class="erp-btn erp-btn-secondary">' . erpIcon('award', 14) . '<span>Admit Card</span></a>'
                . '<a href="' . site_url('student') . '" class="erp-btn erp-btn-secondary">' . erpIcon('arrow-left', 14) . '<span>Portal Home</span></a>',
            'student' => $student,
            'pendingDue' => $pendingDue,
            'feeCleared' => $feeCleared,
            'attPct' => $attPct,
            'exams' => $exams,
            'error' => $error,
        ]);
    }

    public function admitCard()
    {
        $student = $this->student();
        $stuId = (int)$student['id'];
        $examId = (int)$this->request->getGet('exam_id');
        if ($examId < 1) {
            $latest = $this->db->table('tbl_exam_forms')->where(['student_id' => $stuId, 'status !=' => 'Rejected'])->orderBy('id', 'DESC')->get()->getRowArray();
            $examId = $latest ? (int)$latest['exam_id'] : 0;
        }

        $formRow = null;
        $scheduleRows = [];
        if ($examId > 0) {
            $formRow = $this->db->table('tbl_exam_forms ef')
                ->select('ef.*, e.exam_name, e.exam_type, e.academic_year, e.semester, e.start_date, e.end_date')
                ->join('tbl_exams e', 'ef.exam_id = e.id')
                ->where(['ef.exam_id' => $examId, 'ef.student_id' => $stuId, 'ef.status !=' => 'Rejected'])
                ->get()->getRowArray();
            if ($formRow) {
                $scheduleRows = $this->db->table('tbl_exam_schedules es')
                    ->select('es.*, sub.subject_code, sub.subject_name')
                    ->join('tbl_subjects sub', 'es.subject_id = sub.id')
                    ->where('es.exam_id', $examId)->orderBy('es.exam_date', 'ASC')->orderBy('es.start_time', 'ASC')->get()->getResultArray();
            }
        }

        $pageActions = '<a href="' . site_url('student/exam-form') . '" class="erp-btn erp-btn-secondary no-print">' . erpIcon('arrow-left', 14) . '<span>Back to Exam Forms</span></a>'
            . ($formRow ? '<button type="button" onclick="window.print()" class="erp-btn no-print">' . erpIcon('award', 15) . '<span>Print Admit Card</span></button>' : '');

        return view('student/admit_card', [
            'pageTitle' => 'Admit Card',
            'pageSubtitle' => 'Official printable examination hall ticket.',
            'pageActions' => $pageActions,
            'student' => $student,
            'formRow' => $formRow,
            'scheduleRows' => $scheduleRows,
        ]);
    }
}
