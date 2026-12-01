<?php

namespace App\Controllers;

use App\Models\CourseModel;
use App\Models\ExamFormModel;
use App\Models\ExamModel;
use App\Models\ExamScheduleModel;
use App\Models\OnlineTestModel;
use App\Models\OnlineTestQuestionModel;
use App\Models\SubjectModel;

class ExaminationController extends BaseController
{
    public static function computeGrade(float $marks, int $maxMarks, int $passMarks, bool $isAbsent): array
    {
        if ($isAbsent) {
            return ['AB', 'Absent'];
        }
        $pct = $maxMarks > 0 ? ($marks / $maxMarks) * 100.0 : 0.0;
        if ($marks < $passMarks || $pct < 40.0) {
            return ['F', 'Fail'];
        }
        $grade = match (true) {
            $pct >= 90.0 => 'A+',
            $pct >= 80.0 => 'A',
            $pct >= 70.0 => 'B+',
            $pct >= 60.0 => 'B',
            $pct >= 50.0 => 'C',
            default => 'D',
        };
        return [$grade, 'Pass'];
    }

    public function index()
    {
        $canManage = has_permission('exam.manage');
        $courses = (new CourseModel())->orderBy('coursename', 'ASC')->findAll();
        $filters = [
            'course_id' => trim((string)$this->request->getGet('course_id')),
            'semester'  => trim((string)$this->request->getGet('semester')),
            'exam_type' => trim((string)$this->request->getGet('exam_type')),
            'status'    => trim((string)$this->request->getGet('status')),
        ];

        $summary = $this->db->query("
            SELECT COUNT(*) AS total_exams,
                   SUM(CASE WHEN status IN ('Scheduled','Ongoing') THEN 1 ELSE 0 END) AS active_exams,
                   SUM(CASE WHEN status = 'Published' THEN 1 ELSE 0 END) AS published_exams
            FROM tbl_exams
        ")->getRowArray() ?? [];
        $totalResults = (int)$this->db->table('tbl_exam_results')->countAllResults();
        $exams = (new ExamModel())->listWithCounts($filters);

        $pageActions = '<a href="' . site_url('examination/online-tests') . '" class="erp-btn erp-btn-secondary">' . erpIcon('book-open', 14) . '<span>Online Tests</span></a>'
            . '<a href="' . site_url('examination/exam-forms') . '" class="erp-btn erp-btn-secondary">' . erpIcon('clipboard-check', 14) . '<span>Exam Forms</span></a>'
            . ($canManage ? '<a href="' . site_url('examination/add') . '" class="erp-btn">' . erpIcon('plus', 15) . '<span>Create Exam</span></a>' : '');

        return view('examination/index', [
            'pageTitle'      => 'Examinations & Results',
            'pageSubtitle'   => 'Schedule exams, assign date-sheets, record marks, and publish student results.',
            'pageActions'    => $pageActions,
            'summary'        => $summary,
            'totalResults'   => $totalResults,
            'exams'          => $exams,
            'courses'        => $courses,
            'courseFilter'   => $filters['course_id'],
            'semesterFilter' => $filters['semester'],
            'typeFilter'     => $filters['exam_type'],
            'statusFilter'   => $filters['status'],
            'canManage'      => $canManage,
        ]);
    }

    public function add()
    {
        return $this->saveExam(null);
    }

    public function edit(int $id)
    {
        return $this->saveExam($id);
    }

    private function saveExam(?int $id)
    {
        $examModel = new ExamModel();
        $isEdit = $id !== null;
        $form = $isEdit
            ? $examModel->find($id)
            : [
                'exam_name' => '', 'exam_type' => 'Final', 'course_id' => '', 'semester' => '1',
                'academic_year' => date('Y') . '-' . substr((string)(date('Y') + 1), -2),
                'start_date' => date('Y-m-d'), 'end_date' => date('Y-m-d', strtotime('+7 days')), 'status' => 'Scheduled',
            ];

        if (!$form) {
            $this->setFlash('error', 'Examination not found.');
            return redirect()->to(site_url('examination'));
        }

        $courses = (new CourseModel())->orderBy('coursename', 'ASC')->findAll();
        $error = '';

        if ($this->request->getMethod() === 'POST') {
            foreach (['exam_name', 'exam_type', 'course_id', 'semester', 'academic_year', 'start_date', 'end_date', 'status'] as $k) {
                $form[$k] = trim((string)$this->request->getPost($k));
            }
            $courseId = (int)$form['course_id'];
            $semester = (int)$form['semester'];
            $courseRow = (new CourseModel())->find($courseId);

            if ($form['exam_name'] === '' || mb_strlen($form['exam_name']) > 150) {
                $error = 'Exam name is required (max 150 characters).';
            } elseif (!in_array($form['exam_type'], ['Internal', 'Midterm', 'Final', 'Practical'], true)) {
                $error = 'Invalid exam type.';
            } elseif (!$courseRow || $semester < 1 || $semester > (int)$courseRow['total_semesters']) {
                $error = 'Select a valid course and semester within bounds.';
            } elseif ($form['academic_year'] === '' || $form['end_date'] < $form['start_date']) {
                $error = 'Valid academic year and date range are required.';
            } else {
                $payload = [
                    'exam_name'     => $form['exam_name'],
                    'exam_type'     => $form['exam_type'],
                    'course_id'     => $courseId,
                    'semester'      => $semester,
                    'academic_year' => $form['academic_year'],
                    'start_date'    => $form['start_date'],
                    'end_date'      => $form['end_date'],
                    'status'        => in_array($form['status'], ['Scheduled', 'Ongoing', 'Completed', 'Published'], true) ? $form['status'] : 'Scheduled',
                ];
                if ($isEdit) {
                    $examModel->update($id, $payload);
                    $this->setFlash('success', "Examination '{$form['exam_name']}' updated.");
                    return redirect()->to(site_url('examination/view/' . $id));
                }
                $newId = (int)$examModel->insert($payload, true);
                $this->setFlash('success', "Examination '{$form['exam_name']}' created. Add subject date-sheet slots below.");
                return redirect()->to(site_url('examination/view/' . $newId));
            }
        }

        return view('examination/form', [
            'pageTitle'    => $isEdit ? 'Edit Examination' : 'Create Examination',
            'pageSubtitle' => 'Configure exam metadata, course/semester scope, and date window.',
            'isEdit'       => $isEdit,
            'form'         => $form,
            'courses'      => $courses,
            'error'        => $error,
        ]);
    }

    public function view(int $id)
    {
        $exam = $this->db->table('tbl_exams e')->select('e.*, c.coursename')->join('tbl_course c', 'e.course_id = c.id')->where('e.id', $id)->get()->getRowArray();
        if (!$exam) {
            $this->setFlash('error', 'Examination not found.');
            return redirect()->to(site_url('examination'));
        }

        $canManage = has_permission('exam.manage');
        $schedModel = new ExamScheduleModel();
        $error = '';
        if ($this->request->getMethod() === 'POST' && $canManage) {
            $action = (string)$this->request->getPost('action');
            if ($action === 'add_schedule') {
                $subjectId = (int)$this->request->getPost('subject_id');
                $examDate = trim((string)$this->request->getPost('exam_date'));
                $startTime = trim((string)$this->request->getPost('start_time'));
                $endTime = trim((string)$this->request->getPost('end_time'));
                $roomNo = trim((string)$this->request->getPost('room_no'));
                $maxMarks = (int)$this->request->getPost('max_marks');
                $passMarks = (int)$this->request->getPost('pass_marks');

                $subOk = (new SubjectModel())->where(['id' => $subjectId, 'course_id' => (int)$exam['course_id'], 'semester' => (int)$exam['semester']])->first();
                if (!$subOk) {
                    $error = "Selected subject must belong to {$exam['coursename']} Semester {$exam['semester']}.";
                } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $examDate) || $examDate < $exam['start_date'] || $examDate > $exam['end_date']) {
                    $error = "Exam date must fall within {$exam['start_date']} and {$exam['end_date']}.";
                } elseif (strtotime($endTime) <= strtotime($startTime)) {
                    $error = 'End time must be after start time.';
                } elseif ($maxMarks < 1 || $passMarks < 0 || $passMarks > $maxMarks) {
                    $error = 'Pass marks must be between 0 and max marks.';
                } else {
                    try {
                        $schedModel->insert([
                            'exam_id'    => $id,
                            'subject_id' => $subjectId,
                            'exam_date'  => $examDate,
                            'start_time' => strlen($startTime) === 5 ? $startTime . ':00' : $startTime,
                            'end_time'   => strlen($endTime) === 5 ? $endTime . ':00' : $endTime,
                            'room_no'    => $roomNo !== '' ? $roomNo : null,
                            'max_marks'  => $maxMarks,
                            'pass_marks' => $passMarks,
                        ]);
                        $this->setFlash('success', 'Subject added to exam date-sheet.');
                        return redirect()->to(site_url('examination/view/' . $id));
                    } catch (\Throwable $e) {
                        $error = 'This subject is already scheduled in this examination.';
                    }
                }
            } elseif ($action === 'remove_schedule') {
                $schedId = (int)$this->request->getPost('schedule_id');
                if ($schedId > 0) {
                    $schedModel->where(['id' => $schedId, 'exam_id' => $id])->delete();
                    $this->setFlash('success', 'Schedule entry removed.');
                    return redirect()->to(site_url('examination/view/' . $id));
                }
            }
        }

        $schedules = $schedModel->listForExamWithGradedCount($id);
        $availSubjects = (new SubjectModel())
            ->where(['course_id' => (int)$exam['course_id'], 'semester' => (int)$exam['semester'], 'status' => 'Active'])
            ->orderBy('subject_code', 'ASC')
            ->findAll();

        $pageActions = ($canManage ? '<a href="' . site_url('examination/marks?exam_id=' . $id) . '" class="erp-btn">' . erpIcon('edit', 14) . '<span>Enter Marks</span></a>' : '')
            . '<a href="' . site_url('examination/results?exam_id=' . $id) . '" class="erp-btn erp-btn-secondary">' . erpIcon('award', 14) . '<span>Results</span></a>'
            . '<a href="' . site_url('examination') . '" class="erp-btn erp-btn-secondary">' . erpIcon('arrow-left', 14) . '<span>Back</span></a>';

        return view('examination/view', [
            'pageTitle'     => $exam['exam_name'],
            'pageSubtitle'  => $exam['coursename'] . ' · Semester ' . (int)$exam['semester'] . ' · ' . $exam['exam_type'],
            'pageActions'   => $pageActions,
            'exam'          => $exam,
            'schedules'     => $schedules,
            'availSubjects' => $availSubjects,
            'canManage'     => $canManage,
            'error'         => $error,
        ]);
    }

    public function marks()
    {
        $examId = (int)$this->request->getGet('exam_id');
        $subjectId = (int)$this->request->getGet('subject_id');
        $exams = $this->db->table('tbl_exams e')->select('e.id, e.exam_name, e.course_id, e.semester, c.coursename')->join('tbl_course c', 'e.course_id = c.id')->orderBy('e.start_date', 'DESC')->orderBy('e.id', 'DESC')->get()->getResultArray();
        if (!$examId && $exams) {
            $examId = (int)$exams[0]['id'];
        }

        $exam = null;
        $schedules = [];
        $selectedSched = null;
        if ($examId > 0) {
            $exam = $this->db->table('tbl_exams e')->select('e.*, c.coursename')->join('tbl_course c', 'e.course_id = c.id')->where('e.id', $examId)->get()->getRowArray();
            if ($exam) {
                $schedules = $this->db->table('tbl_exam_schedules es')->select('es.*, s.subject_code, s.subject_name')->join('tbl_subjects s', 'es.subject_id = s.id')->where('es.exam_id', $examId)->orderBy('es.exam_date', 'ASC')->get()->getResultArray();
                if (!$subjectId && $schedules) {
                    $subjectId = (int)$schedules[0]['subject_id'];
                }
                foreach ($schedules as $sc) {
                    if ((int)$sc['subject_id'] === $subjectId) {
                        $selectedSched = $sc;
                        break;
                    }
                }
            }
        }

        $error = '';
        if ($this->request->getMethod() === 'POST' && $exam && $selectedSched) {
            $marksMap = (array)($this->request->getPost('marks') ?? []);
            $absentMap = (array)($this->request->getPost('absent') ?? []);
            $remarksMap = (array)($this->request->getPost('remarks') ?? []);
            $maxMarks = (int)$selectedSched['max_marks'];
            $passMarks = min($maxMarks, max(0, (int)$selectedSched['pass_marks']));

            $studentKeys = array_values(array_unique(array_merge(array_keys($marksMap), array_keys($absentMap))));

            try {
                $this->db->transException(true)->transStart();
                foreach ($studentKeys as $stuIdRaw) {
                    $stuId = (int)$stuIdRaw;
                    if ($stuId < 1) {
                        continue;
                    }
                    $isAbsent = isset($absentMap[$stuIdRaw]);
                    $rawScore = $marksMap[$stuIdRaw] ?? '0';
                    if (!$isAbsent && (!is_numeric($rawScore) || (float)$rawScore < 0 || (float)$rawScore > $maxMarks)) {
                        throw new \RuntimeException("Marks must be between 0 and {$maxMarks} for every present student.");
                    }
                    $score = $isAbsent ? 0.0 : round((float)$rawScore, 2);
                    [$grade, $resStatus] = self::computeGrade($score, $maxMarks, $passMarks, $isAbsent);
                    $rem = trim((string)($remarksMap[$stuIdRaw] ?? ''));
                    $this->db->query(
                        "INSERT INTO tbl_exam_results (exam_id, subject_id, student_id, marks_obtained, is_absent, grade, result_status, remarks)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE marks_obtained=VALUES(marks_obtained), is_absent=VALUES(is_absent), grade=VALUES(grade), result_status=VALUES(result_status), remarks=VALUES(remarks)",
                        [$examId, $subjectId, $stuId, number_format($score, 2, '.', ''), $isAbsent ? 1 : 0, $grade, $resStatus, $rem !== '' ? mb_substr($rem, 0, 150) : null]
                    );
                }
                $this->db->transComplete();
                $this->setFlash('success', "Marks saved for {$selectedSched['subject_code']} · {$selectedSched['subject_name']}.");
                return redirect()->to(site_url("examination/marks?exam_id=$examId&subject_id=$subjectId"));
            } catch (\Throwable $e) {
                $this->db->transRollback();
                $error = $e->getMessage();
            }
        }

        $students = [];
        $existingResults = [];
        if ($exam && $selectedSched) {
            $students = $this->db->query(
                "SELECT id, admission_no, roll_no, fullname FROM tbl_students WHERE course_id = ? AND current_semester = ? AND status = 'Active' ORDER BY COALESCE(roll_no, admission_no) ASC, fullname ASC",
                [(int)$exam['course_id'], (int)$exam['semester']]
            )->getResultArray();
            foreach ($this->db->table('tbl_exam_results')->where(['exam_id' => $examId, 'subject_id' => $subjectId])->get()->getResultArray() as $r) {
                $existingResults[(int)$r['student_id']] = $r;
            }
        }

        return view('examination/marks', [
            'pageTitle'       => 'Enter Marks',
            'pageSubtitle'    => 'Record subject scores and auto-compute grades and pass/fail status.',
            'pageActions'     => '<a href="' . site_url('examination') . '" class="erp-btn erp-btn-secondary">' . erpIcon('arrow-left', 14) . '<span>Back to Exams</span></a>',
            'exams'           => $exams,
            'examId'          => $examId,
            'subjectId'       => $subjectId,
            'exam'            => $exam,
            'schedules'       => $schedules,
            'selectedSched'   => $selectedSched,
            'students'        => $students,
            'existingResults' => $existingResults,
            'error'           => $error,
        ]);
    }

    public function results()
    {
        $examId = (int)$this->request->getGet('exam_id');
        $studentId = (int)$this->request->getGet('student_id');
        $exams = $this->db->table('tbl_exams e')->select('e.id, e.exam_name, e.course_id, e.semester, c.coursename')->join('tbl_course c', 'e.course_id = c.id')->orderBy('e.start_date', 'DESC')->orderBy('e.id', 'DESC')->get()->getResultArray();
        if (!$examId && $exams) {
            $examId = (int)$exams[0]['id'];
        }

        $exam = null;
        $schedules = [];
        $students = [];
        $matrix = [];
        $cohortStats = ['students' => 0, 'passed' => 0, 'failed' => 0, 'pending' => 0];

        if ($examId > 0) {
            $exam = $this->db->table('tbl_exams e')->select('e.*, c.coursename')->join('tbl_course c', 'e.course_id = c.id')->where('e.id', $examId)->get()->getRowArray();
            if ($exam) {
                $schedules = $this->db->table('tbl_exam_schedules es')->select('es.*, s.subject_code, s.subject_name')->join('tbl_subjects s', 'es.subject_id = s.id')->where('es.exam_id', $examId)->orderBy('es.exam_date', 'ASC')->orderBy('s.subject_code', 'ASC')->get()->getResultArray();
                $sql = 'SELECT id, admission_no, roll_no, fullname FROM tbl_students WHERE course_id = ? AND current_semester = ?';
                $p = [(int)$exam['course_id'], (int)$exam['semester']];
                if ($studentId > 0) {
                    $sql .= ' AND id = ?';
                    $p[] = $studentId;
                }
                $sql .= ' ORDER BY COALESCE(roll_no, admission_no) ASC, fullname ASC';
                $students = $this->db->query($sql, $p)->getResultArray();
                foreach ($this->db->table('tbl_exam_results')->where('exam_id', $examId)->get()->getResultArray() as $r) {
                    $matrix[(int)$r['student_id']][(int)$r['subject_id']] = $r;
                }

                $cohortStats['students'] = count($students);
                foreach ($students as $st) {
                    $sid = (int)$st['id'];
                    $graded = 0;
                    $hasFailOrAb = false;
                    foreach ($schedules as $sc) {
                        $r = $matrix[$sid][(int)$sc['subject_id']] ?? null;
                        if ($r) {
                            $graded++;
                            if ($r['result_status'] !== 'Pass') {
                                $hasFailOrAb = true;
                            }
                        }
                    }
                    if (!$schedules || $graded < count($schedules)) {
                        $cohortStats['pending']++;
                    } elseif ($hasFailOrAb) {
                        $cohortStats['failed']++;
                    } else {
                        $cohortStats['passed']++;
                    }
                }
            }
        }

        $pageActions = '<button type="button" class="erp-btn erp-btn-secondary no-print" onclick="window.print()">' . erpIcon('printer', 14) . '<span>Print Marksheet</span></button>'
            . '<a href="' . site_url('examination') . '" class="erp-btn erp-btn-secondary no-print">' . erpIcon('arrow-left', 14) . '<span>Back to Exams</span></a>';

        return view('examination/results', [
            'pageTitle'    => ($studentId > 0 && count($students) === 1) ? 'Marksheet: ' . $students[0]['fullname'] : 'Examination Results',
            'pageSubtitle' => $exam ? ($exam['exam_name'] . ' · ' . $exam['coursename'] . ' Semester ' . (int)$exam['semester']) : 'Consolidated grade sheets and pass/fail summaries.',
            'pageActions'  => $pageActions,
            'exams'        => $exams,
            'examId'       => $examId,
            'studentId'    => $studentId,
            'exam'         => $exam,
            'schedules'    => $schedules,
            'students'     => $students,
            'matrix'       => $matrix,
            'cohortStats'  => $cohortStats,
        ]);
    }

    public function onlineTests()
    {
        $canManage = has_permission('exam.manage');
        $testId = (int)$this->request->getGet('id');
        $error = '';
        $testModel = new OnlineTestModel();
        $qModel = new OnlineTestQuestionModel();

        if ($this->request->getMethod() === 'POST' && $canManage) {
            $action = (string)$this->request->getPost('action');
            if ($action === 'create_test') {
                $title = trim((string)$this->request->getPost('title'));
                $courseId = (int)$this->request->getPost('course_id');
                $semester = (int)$this->request->getPost('semester');
                $subjectId = $this->request->getPost('subject_id') ? (int)$this->request->getPost('subject_id') : null;
                $desc = trim((string)$this->request->getPost('description'));
                $duration = max(5, min(240, (int)($this->request->getPost('duration_minutes') ?: 30)));
                $passMarks = max(0.0, (float)($this->request->getPost('pass_marks') ?: 0));
                $status = in_array($this->request->getPost('status'), ['Draft', 'Published', 'Closed'], true) ? (string)$this->request->getPost('status') : 'Published';

                $cRow = (new CourseModel())->find($courseId);
                if ($title === '' || !$cRow || $semester < 1 || $semester > (int)$cRow['total_semesters']) {
                    $error = 'Valid test title, course, and semester are required.';
                } else {
                    $newId = (int)$testModel->insert([
                        'title'            => mb_substr($title, 0, 150),
                        'course_id'        => $courseId,
                        'semester'         => $semester,
                        'subject_id'       => $subjectId ?: null,
                        'description'      => $desc !== '' ? mb_substr($desc, 0, 255) : null,
                        'duration_minutes' => $duration,
                        'total_marks'      => 0.00,
                        'pass_marks'       => $passMarks,
                        'status'           => $status,
                        'created_by_name'  => (string)($this->session->get('admin_name') ?? 'Administrator'),
                    ], true);
                    $this->setFlash('success', "Online test '{$title}' created. Add MCQ questions below.");
                    return redirect()->to(site_url('examination/online-tests?id=' . $newId));
                }
            } elseif ($action === 'add_question') {
                $qTestId = (int)$this->request->getPost('test_id');
                $qText = trim((string)$this->request->getPost('question_text'));
                $optA = trim((string)$this->request->getPost('option_a'));
                $optB = trim((string)$this->request->getPost('option_b'));
                $optC = trim((string)$this->request->getPost('option_c'));
                $optD = trim((string)$this->request->getPost('option_d'));
                $correct = strtoupper(trim((string)$this->request->getPost('correct_option')));
                $marks = (float)($this->request->getPost('marks') ?: 1);

                if ($qTestId < 1 || $qText === '' || $optA === '' || $optB === '' || $optC === '' || $optD === '' || !in_array($correct, ['A', 'B', 'C', 'D'], true) || $marks <= 0) {
                    $error = 'All 4 options, question text, marks > 0, and correct option (A-D) are required.';
                    $testId = $qTestId;
                } else {
                    $this->db->transException(true)->transStart();
                    $nextOrd = ((int)$this->db->query('SELECT COALESCE(MAX(sort_order),0) AS m FROM tbl_online_test_questions WHERE test_id = ?', [$qTestId])->getRow()->m) + 1;
                    $qModel->insert([
                        'test_id'        => $qTestId,
                        'question_text'  => $qText,
                        'option_a'       => $optA,
                        'option_b'       => $optB,
                        'option_c'       => $optC,
                        'option_d'       => $optD,
                        'correct_option' => $correct,
                        'marks'          => $marks,
                        'sort_order'     => $nextOrd,
                    ]);
                    $this->db->query('UPDATE tbl_online_tests SET total_marks = (SELECT COALESCE(SUM(marks),0) FROM tbl_online_test_questions WHERE test_id = ?) WHERE id = ?', [$qTestId, $qTestId]);
                    $this->db->transComplete();
                    $this->setFlash('success', "Question #$nextOrd added to online test.");
                    return redirect()->to(site_url('examination/online-tests?id=' . $qTestId));
                }
            } elseif ($action === 'toggle_status') {
                $tId = (int)$this->request->getPost('test_id');
                $newSt = (string)$this->request->getPost('status');
                if ($tId > 0 && in_array($newSt, ['Draft', 'Published', 'Closed'], true)) {
                    $testModel->update($tId, ['status' => $newSt]);
                    $this->setFlash('success', "Online test status updated to {$newSt}.");
                }
                return redirect()->to(site_url('examination/online-tests' . ($tId > 0 ? '?id=' . $tId : '')));
            } elseif ($action === 'delete_question') {
                $qId = (int)$this->request->getPost('question_id');
                $tId = (int)$this->request->getPost('test_id');
                if ($qId > 0 && $tId > 0) {
                    $this->db->transException(true)->transStart();
                    $qModel->where(['id' => $qId, 'test_id' => $tId])->delete();
                    $this->db->query('UPDATE tbl_online_tests SET total_marks = (SELECT COALESCE(SUM(marks),0) FROM tbl_online_test_questions WHERE test_id = ?) WHERE id = ?', [$tId, $tId]);
                    $this->db->transComplete();
                    $this->setFlash('success', 'Question deleted.');
                }
                return redirect()->to(site_url('examination/online-tests?id=' . $tId));
            }
        }

        $courses = (new CourseModel())->where('status', 'Active')->orderBy('coursename', 'ASC')->findAll();
        $subjects = (new SubjectModel())->where('status', 'Active')->orderBy('subject_code', 'ASC')->findAll();
        $tests = $testModel->listWithStats();

        $activeTest = null;
        $questions = [];
        $attempts = [];
        if ($testId > 0) {
            foreach ($tests as $row) {
                if ((int)$row['id'] === $testId) {
                    $activeTest = $row;
                    break;
                }
            }
            if ($activeTest) {
                $questions = $qModel->where('test_id', $testId)->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->findAll();
                $attempts = $this->db->table('tbl_online_test_attempts a')
                    ->select('a.*, st.admission_no, st.fullname')
                    ->join('tbl_students st', 'a.student_id = st.id')
                    ->where('a.test_id', $testId)
                    ->where('a.submitted_at IS NOT NULL', null, false)
                    ->orderBy('a.submitted_at', 'DESC')
                    ->get()
                    ->getResultArray();
            }
        }

        return view('examination/online_tests', [
            'pageTitle'    => 'Online MCQ Tests',
            'pageSubtitle' => 'Create and publish student portal MCQ tests, manage questions, and review attempt scores.',
            'pageActions'  => '<a href="' . site_url('examination/exam-forms') . '" class="erp-btn erp-btn-secondary">' . erpIcon('clipboard-check', 14) . '<span>Exam Forms</span></a>'
                . '<a href="' . site_url('examination') . '" class="erp-btn erp-btn-secondary">' . erpIcon('arrow-left', 14) . '<span>Back to Exams</span></a>',
            'courses'      => $courses,
            'subjects'     => $subjects,
            'tests'        => $tests,
            'activeTest'   => $activeTest,
            'questions'    => $questions,
            'attempts'     => $attempts,
            'canManage'    => $canManage,
            'error'        => $error,
        ]);
    }

    public function examForms()
    {
        $canManage = has_permission('exam.manage');
        $examFilter = (int)$this->request->getGet('exam_id');
        $statusFilter = trim((string)$this->request->getGet('status'));

        if ($this->request->getMethod() === 'POST' && $canManage) {
            $fId = (int)$this->request->getPost('form_id');
            $newStatus = trim((string)$this->request->getPost('new_status'));
            if ($fId > 0 && in_array($newStatus, ['Approved', 'Rejected', 'Submitted'], true)) {
                (new ExamFormModel())->update($fId, [
                    'status'      => $newStatus,
                    'reviewed_at' => date('Y-m-d H:i:s'),
                ]);
                $this->setFlash('success', "Exam form updated to {$newStatus}.");
            }
            return redirect()->to(site_url('examination/exam-forms' . ($examFilter > 0 ? '?exam_id=' . $examFilter : '')));
        }

        $exams = (new ExamModel())->select('id, exam_name, semester')->orderBy('id', 'DESC')->findAll();
        $builder = $this->db->table('tbl_exam_forms ef')
            ->select('ef.*, st.admission_no, st.fullname, st.roll_no, e.exam_name, e.semester, c.coursename')
            ->join('tbl_students st', 'ef.student_id = st.id')
            ->join('tbl_exams e', 'ef.exam_id = e.id')
            ->join('tbl_course c', 'e.course_id = c.id');
        if ($examFilter > 0) {
            $builder->where('ef.exam_id', $examFilter);
        }
        if (in_array($statusFilter, ['Submitted', 'Approved', 'Rejected'], true)) {
            $builder->where('ef.status', $statusFilter);
        }
        $forms = $builder->orderBy('ef.submitted_at', 'DESC')->orderBy('ef.id', 'DESC')->get()->getResultArray();

        return view('examination/exam_forms', [
            'pageTitle'    => 'Exam Forms & Admit Card Clearance',
            'pageSubtitle' => 'Review student examination registrations, fee/attendance eligibility, and Admit Card approval status.',
            'pageActions'  => '<a href="' . site_url('examination/online-tests') . '" class="erp-btn erp-btn-secondary">' . erpIcon('book-open', 14) . '<span>Online Tests</span></a>'
                . '<a href="' . site_url('examination') . '" class="erp-btn erp-btn-secondary">' . erpIcon('arrow-left', 14) . '<span>Back to Exams</span></a>',
            'exams'        => $exams,
            'forms'        => $forms,
            'examFilter'   => $examFilter,
            'statusFilter' => $statusFilter,
            'canManage'    => $canManage,
        ]);
    }

    public function delete()
    {
        $id = (int)$this->request->getPost('id');
        if ($id > 0) {
            (new ExamModel())->delete($id);
            $this->setFlash('success', 'Examination deleted successfully.');
        }
        return redirect()->to(site_url('examination'));
    }
}
