<?php

namespace App\Controllers;

class AttendanceController extends BaseController
{
    public function index()
    {
        $canManage = has_permission('attendance.manage');
        $courses = $this->db->table('tbl_course')->orderBy('coursename', 'ASC')->get()->getResultArray();
        $subjects = $this->db->table('tbl_subjects')->orderBy('subject_code', 'ASC')->get()->getResultArray();

        $dateFrom = trim((string)$this->request->getGet('date_from'));
        $dateTo = trim((string)$this->request->getGet('date_to'));
        $courseFilter = trim((string)$this->request->getGet('course_id'));
        $semesterFilter = trim((string)$this->request->getGet('semester'));
        $subjectFilter = trim((string)$this->request->getGet('subject_id'));

        $totalSessions = (int)$this->db->table('tbl_attendance_sessions')->countAllResults();
        $todaySessions = (int)$this->db->query("SELECT COUNT(*) AS c FROM tbl_attendance_sessions WHERE attendance_date = CURDATE()")->getRow()->c;
        $recSum = $this->db->query("SELECT COUNT(*) AS t, SUM(CASE WHEN status IN ('Present','Late') THEN 1 ELSE 0 END) AS a FROM tbl_attendance_records")->getRowArray() ?? [];
        $avgAtt = ((int)($recSum['t'] ?? 0)) > 0 ? round(((int)$recSum['a'] / (int)$recSum['t']) * 100, 1) : 0.0;

        $builder = $this->db->table('tbl_attendance_sessions a')
            ->select("a.*, c.coursename, s.subject_code, s.subject_name, f.fullname AS faculty_name,
                      (SELECT COUNT(*) FROM tbl_attendance_records r WHERE r.session_id = a.id) AS total_marked,
                      (SELECT COUNT(*) FROM tbl_attendance_records r WHERE r.session_id = a.id AND r.status IN ('Present','Late')) AS present_count")
            ->join('tbl_course c', 'a.course_id = c.id')
            ->join('tbl_subjects s', 'a.subject_id = s.id')
            ->join('tbl_faculty f', 'a.faculty_id = f.id', 'left');

        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) $builder->where('a.attendance_date >=', $dateFrom);
        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) $builder->where('a.attendance_date <=', $dateTo);
        if ($courseFilter !== '' && ctype_digit($courseFilter)) $builder->where('a.course_id', (int)$courseFilter);
        if ($semesterFilter !== '' && ctype_digit($semesterFilter)) $builder->where('a.semester', (int)$semesterFilter);
        if ($subjectFilter !== '' && ctype_digit($subjectFilter)) $builder->where('a.subject_id', (int)$subjectFilter);

        $sessions = $builder->orderBy('a.attendance_date', 'DESC')->orderBy('a.id', 'DESC')->limit(50)->get()->getResultArray();
        $pageActions = '<a href="' . site_url('attendance/report') . '" class="erp-btn erp-btn-secondary">' . erpIcon('sliders', 14) . '<span>Attendance Report</span></a>'
            . ($canManage ? '<a href="' . site_url('attendance/mark') . '" class="erp-btn">' . erpIcon('clipboard-check', 15) . '<span>Mark Attendance</span></a>' : '');

        return view('attendance/index', [
            'pageTitle' => 'Attendance Register',
            'pageSubtitle' => 'Track daily subject attendance sessions and monitor student attendance thresholds.',
            'pageActions' => $pageActions,
            'totalSessions' => $totalSessions,
            'todaySessions' => $todaySessions,
            'avgAtt' => $avgAtt,
            'sessions' => $sessions,
            'courses' => $courses,
            'subjects' => $subjects,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'courseFilter' => $courseFilter,
            'semesterFilter' => $semesterFilter,
            'subjectFilter' => $subjectFilter,
            'canManage' => $canManage,
        ]);
    }

    public function mark()
    {
        $courses = $this->db->table('tbl_course')->where('status', 'Active')->orderBy('coursename', 'ASC')->get()->getResultArray();
        $subjects = $this->db->table('tbl_subjects')->where('status', 'Active')->orderBy('subject_code', 'ASC')->get()->getResultArray();
        $facultyList = $this->db->table('tbl_faculty')->where('status', 'Active')->orderBy('fullname', 'ASC')->get()->getResultArray();

        $sessionId = (int)$this->request->getGet('session_id');
        $attendanceDate = trim((string)($this->request->getGet('attendance_date') ?: date('Y-m-d')));
        $courseId = (int)$this->request->getGet('course_id');
        $semester = max(1, (int)$this->request->getGet('semester'));
        $subjectId = (int)$this->request->getGet('subject_id');
        $facultyId = $this->request->getGet('faculty_id') ? (int)$this->request->getGet('faculty_id') : null;
        $topic = '';
        $existingRecords = [];
        $error = '';

        if ($sessionId > 0) {
            $loaded = $this->db->table('tbl_attendance_sessions')->where('id', $sessionId)->get()->getRowArray();
            if ($loaded) {
                $attendanceDate = $loaded['attendance_date'];
                $courseId = (int)$loaded['course_id'];
                $semester = (int)$loaded['semester'];
                $subjectId = (int)$loaded['subject_id'];
                $facultyId = $loaded['faculty_id'] ? (int)$loaded['faculty_id'] : null;
                $topic = (string)($loaded['topic'] ?? '');
            }
        }

        if ($this->request->getMethod() === 'POST') {
            $attendanceDate = trim((string)($this->request->getPost('attendance_date') ?: date('Y-m-d')));
            $courseId = (int)$this->request->getPost('course_id');
            $semester = (int)$this->request->getPost('semester');
            $subjectId = (int)$this->request->getPost('subject_id');
            $facultyId = trim((string)$this->request->getPost('faculty_id')) !== '' ? (int)$this->request->getPost('faculty_id') : null;
            $topic = trim((string)$this->request->getPost('topic'));

            $subRow = $this->db->table('tbl_subjects')->where('id', $subjectId)->get()->getRowArray();
            $statuses = (array)($this->request->getPost('status') ?? []);
            $remarks = (array)($this->request->getPost('remarks') ?? []);

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $attendanceDate)) {
                $error = 'Please select a valid date.';
            } elseif (!$subRow || (int)$subRow['course_id'] !== $courseId || (int)$subRow['semester'] !== $semester) {
                $error = 'Selected subject must belong to the chosen course and semester.';
            } elseif (!$statuses) {
                $error = 'No student attendance entries were submitted.';
            } else {
                $this->db->transStart();
                $existingSess = $this->db->table('tbl_attendance_sessions')->where(['attendance_date' => $attendanceDate, 'subject_id' => $subjectId])->get()->getRowArray();
                $resolvedFac = $facultyId ?: ($subRow['faculty_id'] ? (int)$subRow['faculty_id'] : null);
                $markerId = $this->session->get('user_type') === 'user' ? (int)$this->session->get('user_id') : null;

                if ($existingSess) {
                    $sessId = (int)$existingSess['id'];
                    $this->db->table('tbl_attendance_sessions')->where('id', $sessId)->update([
                        'faculty_id' => $resolvedFac,
                        'topic' => $topic !== '' ? $topic : null,
                        'marked_by_user_id' => $markerId ?: null,
                    ]);
                } else {
                    $this->db->table('tbl_attendance_sessions')->insert([
                        'attendance_date' => $attendanceDate,
                        'course_id' => $courseId,
                        'semester' => $semester,
                        'subject_id' => $subjectId,
                        'faculty_id' => $resolvedFac,
                        'topic' => $topic !== '' ? $topic : null,
                        'marked_by_user_id' => $markerId ?: null,
                    ]);
                    $sessId = (int)$this->db->insertID();
                }

                foreach ($statuses as $stuIdRaw => $stVal) {
                    $stuId = (int)$stuIdRaw;
                    if ($stuId < 1 || !in_array($stVal, ['Present', 'Absent', 'Late', 'Excused'], true)) continue;
                    $rem = trim((string)($remarks[$stuIdRaw] ?? ''));
                    $this->db->query(
                        "INSERT INTO tbl_attendance_records (session_id, student_id, status, remarks) VALUES (?, ?, ?, ?)
                         ON DUPLICATE KEY UPDATE status = VALUES(status), remarks = VALUES(remarks)",
                        [$sessId, $stuId, $stVal, $rem !== '' ? mb_substr($rem, 0, 150) : null]
                    );
                }
                $this->db->transComplete();
                $this->setFlash('success', "Attendance saved for $attendanceDate.");
                return redirect()->to(site_url('attendance/view/' . $sessId));
            }
        }

        $students = [];
        $selectedSubjectRow = null;
        if ($courseId > 0 && $semester > 0 && $subjectId > 0 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $attendanceDate)) {
            $selectedSubjectRow = $this->db->table('tbl_subjects')->where(['id' => $subjectId, 'course_id' => $courseId, 'semester' => $semester])->get()->getRowArray();
            if ($selectedSubjectRow) {
                if (!$facultyId && !empty($selectedSubjectRow['faculty_id'])) $facultyId = (int)$selectedSubjectRow['faculty_id'];
                $matchedSess = $this->db->table('tbl_attendance_sessions')->where(['attendance_date' => $attendanceDate, 'subject_id' => $subjectId])->get()->getRowArray();
                if ($matchedSess) {
                    if ($topic === '') $topic = (string)($matchedSess['topic'] ?? '');
                    foreach ($this->db->table('tbl_attendance_records')->where('session_id', (int)$matchedSess['id'])->get()->getResultArray() as $rec) {
                        $existingRecords[(int)$rec['student_id']] = $rec;
                    }
                }
                $students = $this->db->query("SELECT id, admission_no, roll_no, fullname FROM tbl_students WHERE course_id = ? AND current_semester = ? AND status = 'Active' ORDER BY COALESCE(roll_no, admission_no) ASC, fullname ASC", [$courseId, $semester])->getResultArray();
            }
        }

        return view('attendance/mark', [
            'pageTitle' => 'Mark Attendance',
            'pageSubtitle' => 'Load an active class roster by date, course, semester, and subject to record attendance.',
            'courses' => $courses,
            'subjects' => $subjects,
            'facultyList' => $facultyList,
            'attendanceDate' => $attendanceDate,
            'courseId' => $courseId,
            'semester' => $semester,
            'subjectId' => $subjectId,
            'facultyId' => $facultyId,
            'topic' => $topic,
            'students' => $students,
            'selectedSubjectRow' => $selectedSubjectRow,
            'existingRecords' => $existingRecords,
            'error' => $error,
        ]);
    }

    public function view(int $id)
    {
        $session = $this->db->table('tbl_attendance_sessions a')
            ->select('a.*, c.coursename, s.subject_code, s.subject_name, f.fullname AS faculty_name')
            ->join('tbl_course c', 'a.course_id = c.id')
            ->join('tbl_subjects s', 'a.subject_id = s.id')
            ->join('tbl_faculty f', 'a.faculty_id = f.id', 'left')
            ->where('a.id', $id)->get()->getRowArray();
        if (!$session) {
            $this->setFlash('error', 'Attendance session not found.');
            return redirect()->to(site_url('attendance'));
        }
        $records = $this->db->query("SELECT r.*, st.admission_no, st.roll_no, st.fullname FROM tbl_attendance_records r INNER JOIN tbl_students st ON r.student_id = st.id WHERE r.session_id = ? ORDER BY COALESCE(st.roll_no, st.admission_no) ASC, st.fullname ASC", [$id])->getResultArray();
        $counts = ['Present' => 0, 'Absent' => 0, 'Late' => 0, 'Excused' => 0];
        foreach ($records as $r) {
            if (isset($counts[$r['status']])) $counts[$r['status']]++;
        }
        $pageActions = (has_permission('attendance.manage') ? '<a href="' . site_url('attendance/mark?session_id=' . $id) . '" class="erp-btn">' . erpIcon('edit', 14) . '<span>Edit Attendance</span></a>' : '')
            . '<a href="' . site_url('attendance') . '" class="erp-btn erp-btn-secondary">' . erpIcon('arrow-left', 14) . '<span>Back to Register</span></a>';

        return view('attendance/view', [
            'pageTitle' => 'Attendance Sheet: ' . $session['subject_code'],
            'pageSubtitle' => $session['attendance_date'] . ' · ' . $session['coursename'] . ' (Semester ' . (int)$session['semester'] . ')',
            'pageActions' => $pageActions,
            'session' => $session,
            'records' => $records,
            'counts' => $counts,
        ]);
    }

    public function report()
    {
        $courses = $this->db->table('tbl_course')->orderBy('coursename', 'ASC')->get()->getResultArray();
        $subjects = $this->db->table('tbl_subjects')->orderBy('subject_code', 'ASC')->get()->getResultArray();

        $courseFilter = trim((string)$this->request->getGet('course_id'));
        $semesterFilter = trim((string)$this->request->getGet('semester'));
        $subjectFilter = trim((string)$this->request->getGet('subject_id'));
        $dateFrom = trim((string)$this->request->getGet('date_from'));
        $dateTo = trim((string)$this->request->getGet('date_to'));

        $builder = $this->db->table('tbl_students st')
            ->select("st.id, st.admission_no, st.fullname, st.current_semester, c.coursename,
                      COUNT(r.id) AS total_classes,
                      SUM(CASE WHEN r.status IN ('Present','Late') THEN 1 ELSE 0 END) AS attended_classes,
                      SUM(CASE WHEN r.status = 'Absent' THEN 1 ELSE 0 END) AS absent_classes")
            ->join('tbl_course c', 'st.course_id = c.id')
            ->join('tbl_attendance_records r', 'r.student_id = st.id')
            ->join('tbl_attendance_sessions sess', 'r.session_id = sess.id');

        if ($courseFilter !== '' && ctype_digit($courseFilter)) $builder->where('st.course_id', (int)$courseFilter);
        if ($semesterFilter !== '' && ctype_digit($semesterFilter)) $builder->where('sess.semester', (int)$semesterFilter);
        if ($subjectFilter !== '' && ctype_digit($subjectFilter)) $builder->where('sess.subject_id', (int)$subjectFilter);
        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) $builder->where('sess.attendance_date >=', $dateFrom);
        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) $builder->where('sess.attendance_date <=', $dateTo);

        $rows = $builder->groupBy('st.id, st.admission_no, st.fullname, st.current_semester, c.coursename')->orderBy('st.fullname', 'ASC')->get()->getResultArray();
        $pageActions = '<button type="button" class="erp-btn erp-btn-secondary" onclick="window.print()">Print Report</button>'
            . '<a href="' . site_url('attendance') . '" class="erp-btn erp-btn-secondary">' . erpIcon('arrow-left', 14) . '<span>Back to Register</span></a>';

        return view('attendance/report', [
            'pageTitle' => 'Attendance Report',
            'pageSubtitle' => 'Student-wise attendance percentages and < 75% compliance monitoring.',
            'pageActions' => $pageActions,
            'rows' => $rows,
            'courses' => $courses,
            'subjects' => $subjects,
            'courseFilter' => $courseFilter,
            'semesterFilter' => $semesterFilter,
            'subjectFilter' => $subjectFilter,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }

    public function delete()
    {
        $id = (int)$this->request->getPost('id');
        if ($id > 0) {
            $this->db->table('tbl_attendance_sessions')->where('id', $id)->delete();
            $this->setFlash('success', 'Attendance session deleted successfully.');
        }
        return redirect()->to(site_url('attendance'));
    }
}
