<?php

namespace App\Controllers;

use App\Libraries\SemesterDatasetService;
use App\Libraries\XlsxExporter;

class StudentController extends BaseController
{
    public function index()
    {
        $search = trim((string)$this->request->getGet('search'));
        $deptFilter = trim((string)$this->request->getGet('department_id'));
        $courseFilter = trim((string)$this->request->getGet('course_id'));
        $semFilter = trim((string)$this->request->getGet('semester'));
        $statusFilter = trim((string)$this->request->getGet('status'));

        $builder = $this->db->table('tbl_students s')
            ->select('s.*, d.departmentname, c.coursename')
            ->join('tbl_department d', 's.department_id = d.id')
            ->join('tbl_course c', 's.course_id = c.id');

        if ($search !== '') {
            $builder->groupStart()->like('s.admission_no', $search)->orLike('s.fullname', $search)->orLike('s.email', $search)->orLike('s.roll_no', $search)->groupEnd();
        }
        if ($deptFilter !== '' && ctype_digit($deptFilter)) $builder->where('s.department_id', (int)$deptFilter);
        if ($courseFilter !== '' && ctype_digit($courseFilter)) $builder->where('s.course_id', (int)$courseFilter);
        if ($semFilter !== '' && ctype_digit($semFilter)) $builder->where('s.current_semester', (int)$semFilter);
        if (in_array($statusFilter, ['Active', 'Inactive', 'Graduated', 'Suspended'], true)) $builder->where('s.status', $statusFilter);

        $students = $builder->orderBy('s.id', 'DESC')->get()->getResultArray();
        $departments = $this->db->table('tbl_department')->orderBy('departmentname', 'ASC')->get()->getResultArray();
        $courses = $this->db->table('tbl_course')->orderBy('coursename', 'ASC')->get()->getResultArray();

        $qsArr = array_filter(['search' => $search, 'department_id' => $deptFilter, 'course_id' => $courseFilter, 'semester' => $semFilter, 'status' => $statusFilter], fn($v) => $v !== '');
        $qs = $qsArr ? ('?' . http_build_query($qsArr)) : '';
        $pageActions = '<a href="' . site_url('students/semester-report' . $qs) . '" class="erp-btn erp-btn-secondary">' . erpIcon('layers', 15) . '<span>Semester-Wise Data</span></a>'
            . '<a href="' . site_url('students/export-excel?' . http_build_query(array_merge($qsArr, ['format' => 'xlsx']))) . '" class="erp-btn erp-btn-secondary">' . erpIcon('download', 15) . '<span>Export All Students (.xlsx)</span></a>'
            . (has_permission('student.create') ? '<a href="' . site_url('students/add') . '" class="erp-btn">' . erpIcon('user-plus', 15) . '<span>Add Student</span></a>' : '');

        return view('students/list', [
            'pageTitle' => 'Students',
            'pageSubtitle' => 'Manage student admissions, course enrollments, semesters, and portal accounts.',
            'pageActions' => $pageActions,
            'students' => $students,
            'departments' => $departments,
            'courses' => $courses,
            'search' => $search,
            'deptFilter' => $deptFilter,
            'courseFilter' => $courseFilter,
            'semFilter' => $semFilter,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function add()
    {
        $departments = $this->db->table('tbl_department')->where('status', 'Active')->orderBy('departmentname', 'ASC')->get()->getResultArray();
        $courses = $this->db->table('tbl_course')->where('status', 'Active')->orderBy('coursename', 'ASC')->get()->getResultArray();
        $error = '';
        $form = ['admission_no' => '', 'roll_no' => '', 'fullname' => '', 'email' => '', 'phone' => '', 'gender' => '', 'dob' => '', 'address' => '', 'guardian_name' => '', 'guardian_phone' => '', 'department_id' => (string)$this->request->getGet('department_id'), 'course_id' => (string)$this->request->getGet('course_id'), 'current_semester' => '1', 'admission_date' => date('Y-m-d'), 'status' => 'Active'];

        if ($this->request->getMethod() === 'POST') {
            foreach (array_keys($form) as $k) {
                $form[$k] = trim((string)$this->request->getPost($k));
            }
            if ($form['current_semester'] === '') $form['current_semester'] = '1';
            if ($form['admission_date'] === '') $form['admission_date'] = date('Y-m-d');
            if ($form['status'] === '') $form['status'] = 'Active';

            $deptId = (int)$form['department_id'];
            $courseId = (int)$form['course_id'];
            $semester = (int)$form['current_semester'];
            $course = $this->db->table('tbl_course')->where(['id' => $courseId, 'status' => 'Active'])->get()->getRowArray();

            $portalEnabled = $this->request->getPost('portal_enabled') === '1' ? 1 : 0;
            $portalPw = (string)$this->request->getPost('portal_password');

            if ($form['fullname'] === '' || !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
                $error = 'Valid full name and email are required.';
            } elseif (!$course || (int)$course['departmentid'] !== $deptId) {
                $error = 'Select an active course belonging to the chosen department.';
            } elseif ($semester < 1 || $semester > (int)$course['total_semesters']) {
                $error = "Semester must be between 1 and {$course['total_semesters']}.";
            } elseif ($portalEnabled && mb_strlen($portalPw) < 6) {
                $error = 'Portal password must be at least 6 characters when portal login is enabled.';
            } else {
                $admNo = $form['admission_no'] !== '' ? $form['admission_no'] : sprintf('DBSIS-%s-%04d', date('Y'), ((int)$this->db->query("SELECT COALESCE(MAX(id),0) AS m FROM tbl_students")->getRow()->m) + 1);
                try {
                    $this->db->table('tbl_students')->insert([
                        'admission_no' => $admNo,
                        'roll_no' => $form['roll_no'] !== '' ? $form['roll_no'] : null,
                        'fullname' => $form['fullname'],
                        'email' => $form['email'],
                        'phone' => $form['phone'] !== '' ? $form['phone'] : null,
                        'gender' => in_array($form['gender'], ['Male', 'Female', 'Other'], true) ? $form['gender'] : null,
                        'dob' => $form['dob'] !== '' ? $form['dob'] : null,
                        'address' => $form['address'] !== '' ? $form['address'] : null,
                        'guardian_name' => $form['guardian_name'] !== '' ? $form['guardian_name'] : null,
                        'guardian_phone' => $form['guardian_phone'] !== '' ? $form['guardian_phone'] : null,
                        'department_id' => $deptId,
                        'course_id' => $courseId,
                        'current_semester' => $semester,
                        'admission_date' => $form['admission_date'],
                        'status' => in_array($form['status'], ['Active', 'Inactive', 'Graduated', 'Suspended'], true) ? $form['status'] : 'Active',
                        'portal_enabled' => $portalEnabled,
                        'portal_password' => $portalPw !== '' ? password_hash($portalPw, PASSWORD_DEFAULT) : null,
                    ]);
                    $newId = (int)$this->db->insertID();
                    $initSemStatus = match ($form['status']) {
                        'Graduated' => 'Completed',
                        'Inactive', 'Suspended' => 'Dropped',
                        default => 'Active',
                    };
                    SemesterDatasetService::syncStudentSemesterRecord($newId, $courseId, $semester, null, $initSemStatus, $form['roll_no'] ?: null, $form['admission_date']);
                    $this->setFlash('success', "Student '{$form['fullname']}' ($admNo) enrolled successfully.");
                    return redirect()->to(site_url('students/profile/' . $newId));
                } catch (\Throwable $e) {
                    $error = 'Admission number or email already exists.';
                }
            }
        }

        return view('students/form', [
            'pageTitle' => 'Add Student',
            'pageSubtitle' => 'Enroll a new student and optionally enable Student Portal login.',
            'isEdit' => false,
            'form' => $form,
            'departments' => $departments,
            'courses' => $courses,
            'error' => $error,
        ]);
    }

    public function edit(int $id)
    {
        $student = $this->db->table('tbl_students')->where('id', $id)->get()->getRowArray();
        if (!$student) {
            $this->setFlash('error', 'Student not found.');
            return redirect()->to(site_url('students'));
        }
        $origCourseId = (int)$student['course_id'];
        $origSemester = (int)$student['current_semester'];

        $departments = $this->db->table('tbl_department')->orderBy('departmentname', 'ASC')->get()->getResultArray();
        $courses = $this->db->table('tbl_course')->orderBy('coursename', 'ASC')->get()->getResultArray();
        $error = '';

        if ($this->request->getMethod() === 'POST') {
            $fields = ['admission_no', 'roll_no', 'fullname', 'email', 'phone', 'gender', 'dob', 'address', 'guardian_name', 'guardian_phone', 'department_id', 'course_id', 'current_semester', 'admission_date', 'status'];
            foreach ($fields as $f) {
                $student[$f] = trim((string)$this->request->getPost($f));
            }
            $deptId = (int)$student['department_id'];
            $courseId = (int)$student['course_id'];
            $semester = (int)$student['current_semester'];
            $course = $this->db->table('tbl_course')->where('id', $courseId)->get()->getRowArray();

            $portalEnabled = $this->request->getPost('portal_enabled') === '1' ? 1 : 0;
            $portalPw = (string)$this->request->getPost('portal_password');
            $hasExistingPw = !empty($student['portal_password']);

            if ($student['admission_no'] === '' || $student['fullname'] === '' || !filter_var($student['email'], FILTER_VALIDATE_EMAIL)) {
                $error = 'Admission number, full name, and valid email are required.';
            } elseif (!$course || (int)$course['departmentid'] !== $deptId || $semester < 1 || $semester > (int)$course['total_semesters']) {
                $error = 'Valid course/department and semester within bounds are required.';
            } elseif ($portalEnabled && !$hasExistingPw && mb_strlen($portalPw) < 6) {
                $error = 'Set a Student Portal password (min 6 characters) before enabling portal login.';
            } else {
                $newHash = $portalPw !== '' ? password_hash($portalPw, PASSWORD_DEFAULT) : ($student['portal_password'] ?? null);
                $this->db->table('tbl_students')->where('id', $id)->update([
                    'admission_no' => $student['admission_no'],
                    'roll_no' => $student['roll_no'] !== '' ? $student['roll_no'] : null,
                    'fullname' => $student['fullname'],
                    'email' => $student['email'],
                    'phone' => $student['phone'] !== '' ? $student['phone'] : null,
                    'gender' => in_array($student['gender'], ['Male', 'Female', 'Other'], true) ? $student['gender'] : null,
                    'dob' => $student['dob'] !== '' ? $student['dob'] : null,
                    'address' => $student['address'] !== '' ? $student['address'] : null,
                    'guardian_name' => $student['guardian_name'] !== '' ? $student['guardian_name'] : null,
                    'guardian_phone' => $student['guardian_phone'] !== '' ? $student['guardian_phone'] : null,
                    'department_id' => $deptId,
                    'course_id' => $courseId,
                    'current_semester' => $semester,
                    'admission_date' => $student['admission_date'],
                    'status' => $student['status'],
                    'portal_enabled' => $portalEnabled,
                    'portal_password' => $newHash,
                ]);

                if ($origCourseId === $courseId && $semester > $origSemester) {
                    $this->db->query("UPDATE tbl_student_semesters SET enrollment_status = 'Promoted', completed_at = COALESCE(completed_at, CURDATE()) WHERE student_id = ? AND course_id = ? AND semester < ? AND enrollment_status = 'Active'", [$id, $courseId, $semester]);
                }
                $newSemStatus = match ($student['status']) {
                    'Graduated' => 'Completed',
                    'Inactive', 'Suspended' => 'Dropped',
                    default => 'Active',
                };
                SemesterDatasetService::syncStudentSemesterRecord($id, $courseId, $semester, null, $newSemStatus, $student['roll_no'] ?: null, $student['admission_date']);

                $this->setFlash('success', "Student '{$student['fullname']}' updated successfully.");
                return redirect()->to(site_url('students/profile/' . $id));
            }
        }

        return view('students/form', [
            'pageTitle' => 'Edit Student',
            'pageSubtitle' => 'Update student details, semester promotion, and portal access.',
            'isEdit' => true,
            'form' => $student,
            'departments' => $departments,
            'courses' => $courses,
            'error' => $error,
        ]);
    }

    public function profile(int $id)
    {
        $student = $this->db->table('tbl_students s')
            ->select('s.*, d.departmentname, c.coursename, c.duration, c.total_semesters, c.fee')
            ->join('tbl_department d', 's.department_id = d.id')
            ->join('tbl_course c', 's.course_id = c.id')
            ->where('s.id', $id)
            ->get()->getRowArray();

        if (!$student) {
            $this->setFlash('error', 'Student not found.');
            return redirect()->to(site_url('students'));
        }

        $semFilter = max(0, (int)($this->request->getGet('sem') ?? 0));
        $scopes = [
            'attendance' => has_permission('attendance.view'),
            'exams' => has_permission('exam.view'),
            'fees' => has_permission('fees.view'),
            'library' => has_permission('library.view'),
        ];
        $semesterHistory = SemesterDatasetService::getDataset(['student_id' => $id], $scopes);

        $attSummary = ['total_classes' => 0, 'attended_classes' => 0];
        if ($scopes['attendance']) {
            $sql = "SELECT COUNT(*) AS total_classes, SUM(CASE WHEN ar.status IN ('Present','Late') THEN 1 ELSE 0 END) AS attended_classes FROM tbl_attendance_records ar INNER JOIN tbl_attendance_sessions sess ON ar.session_id = sess.id WHERE ar.student_id = ?";
            $p = [$id];
            if ($semFilter > 0) { $sql .= ' AND sess.semester = ?'; $p[] = $semFilter; }
            $attSummary = $this->db->query($sql, $p)->getRowArray() ?: $attSummary;
        }

        $examResults = [];
        if ($scopes['exams']) {
            $b = $this->db->table('tbl_exam_results er')
                ->select('er.*, e.exam_name, e.semester AS exam_semester, s.subject_code, s.subject_name, COALESCE(es.max_marks, s.max_marks) AS max_marks')
                ->join('tbl_exams e', 'er.exam_id = e.id')
                ->join('tbl_subjects s', 'er.subject_id = s.id')
                ->join('tbl_exam_schedules es', 'es.exam_id = er.exam_id AND es.subject_id = er.subject_id', 'left')
                ->where('er.student_id', $id);
            if ($semFilter > 0) $b->where('e.semester', $semFilter);
            $examResults = $b->orderBy('e.start_date', 'DESC')->limit(12)->get()->getResultArray();
        }

        $studentFees = [];
        $studentPayments = [];
        $feeTotals = ['billed' => 0.0, 'paid' => 0.0, 'due' => 0.0];
        if ($scopes['fees']) {
            $fb = $this->db->table('tbl_student_fees')->where('student_id', $id);
            if ($semFilter > 0) $fb->where('semester', $semFilter);
            $studentFees = $fb->orderBy('due_date', 'ASC')->get()->getResultArray();
            foreach ($studentFees as $sf) {
                if (!in_array($sf['status'], ['Waived', 'Cancelled'], true)) {
                    $feeTotals['billed'] += (float)$sf['net_amount'];
                    $feeTotals['paid'] += (float)$sf['paid_amount'];
                    $feeTotals['due'] += max(0.0, (float)$sf['net_amount'] - (float)$sf['paid_amount']);
                }
            }
            $pb = $this->db->table('tbl_fee_payments p')->select('p.*, sf.invoice_no, sf.fee_title')->join('tbl_student_fees sf', 'p.student_fee_id = sf.id')->where('p.student_id', $id);
            if ($semFilter > 0) $pb->where('sf.semester', $semFilter);
            $studentPayments = $pb->orderBy('p.payment_date', 'DESC')->limit(10)->get()->getResultArray();
        }

        $pageActions = (has_permission('student.edit') ? '<a href="' . site_url('students/edit/' . $id) . '" class="erp-btn">' . erpIcon('edit', 14) . '<span>Edit Student</span></a>' : '')
            . '<a href="' . site_url('students') . '" class="erp-btn erp-btn-secondary">' . erpIcon('arrow-left', 14) . '<span>Back to Students</span></a>';

        return view('students/profile', [
            'pageTitle' => $student['fullname'],
            'pageSubtitle' => $student['admission_no'] . ' · ' . $student['coursename'] . ' (Semester ' . (int)$student['current_semester'] . ')',
            'pageActions' => $pageActions,
            'student' => $student,
            'semFilter' => $semFilter,
            'scopes' => $scopes,
            'semesterHistory' => $semesterHistory,
            'attSummary' => $attSummary,
            'examResults' => $examResults,
            'studentFees' => $studentFees,
            'studentPayments' => $studentPayments,
            'feeTotals' => $feeTotals,
        ]);
    }

    public function semesterReport()
    {
        $filters = [
            'department_id' => (int)($this->request->getGet('department_id') ?? 0),
            'course_id' => (int)($this->request->getGet('course_id') ?? 0),
            'semester' => (int)($this->request->getGet('semester') ?? 0),
            'academic_year' => trim((string)$this->request->getGet('academic_year')),
            'enrollment_status' => trim((string)$this->request->getGet('enrollment_status')),
            'status' => trim((string)$this->request->getGet('status')),
            'search' => trim((string)$this->request->getGet('search')),
        ];
        $scopes = [
            'attendance' => has_permission('attendance.view') || has_permission('reports.view'),
            'exams' => has_permission('exam.view') || has_permission('reports.view'),
            'fees' => has_permission('fees.view') || has_permission('reports.view'),
            'library' => has_permission('library.view') || has_permission('reports.view'),
        ];

        $rows = SemesterDatasetService::getDataset($filters, $scopes);
        $departments = $this->db->table('tbl_department')->orderBy('departmentname', 'ASC')->get()->getResultArray();
        $courses = $this->db->table('tbl_course')->orderBy('coursename', 'ASC')->get()->getResultArray();
        $academicYears = array_column($this->db->query("SELECT DISTINCT academic_year FROM tbl_student_semesters ORDER BY academic_year DESC")->getResultArray(), 'academic_year');

        $qsArr = array_filter($filters, fn($v) => $v !== 0 && $v !== '');
        $qsSuffix = $qsArr ? ('&' . http_build_query($qsArr)) : '';
        $pageActions = '<a href="' . site_url('students/export-excel?format=xlsx' . $qsSuffix) . '" class="erp-btn erp-btn-success">' . erpIcon('download', 14) . '<span>Export All Students (.xlsx)</span></a>'
            . '<a href="' . site_url('students/export-excel?format=csv' . $qsSuffix) . '" class="erp-btn erp-btn-secondary">' . erpIcon('receipt', 14) . '<span>Export All CSV</span></a>'
            . '<a href="' . site_url('students') . '" class="erp-btn erp-btn-secondary">' . erpIcon('arrow-left', 14) . '<span>Directory</span></a>';

        return view('students/semester_report', [
            'pageTitle' => 'Semester-Wise Student Data & Excel Export',
            'pageSubtitle' => 'All enrolled students organized semester-by-semester across attendance, examinations, fees, and library.',
            'pageActions' => $pageActions,
            'rows' => $rows,
            'filters' => $filters,
            'scopes' => $scopes,
            'departments' => $departments,
            'courses' => $courses,
            'academicYears' => $academicYears,
        ]);
    }

    public function exportExcel()
    {
        $format = strtolower(trim((string)$this->request->getGet('format')));
        if (!in_array($format, ['xlsx', 'csv'], true)) {
            $format = 'xlsx';
        }

        // Strict cohort-wide filters (never per-student student_id)
        $filters = [
            'department_id' => (int)($this->request->getGet('department_id') ?? 0),
            'course_id' => (int)($this->request->getGet('course_id') ?? 0),
            'semester' => (int)($this->request->getGet('semester') ?? 0),
            'academic_year' => trim((string)$this->request->getGet('academic_year')),
            'enrollment_status' => trim((string)$this->request->getGet('enrollment_status')),
            'status' => trim((string)$this->request->getGet('status')),
            'search' => trim((string)$this->request->getGet('search')),
        ];
        $scopes = [
            'attendance' => has_permission('attendance.view') || has_permission('reports.view'),
            'exams' => has_permission('exam.view') || has_permission('reports.view'),
            'fees' => has_permission('fees.view') || has_permission('reports.view'),
            'library' => has_permission('library.view') || has_permission('reports.view'),
        ];

        $dataset = SemesterDatasetService::getDataset($filters, $scopes);
        $export = SemesterDatasetService::buildExportColumnsAndRows($dataset, $scopes);

        $baseName = 'dbsis_all_students_semester_wise_' . date('Ymd_His');
        if ($filters['semester'] > 0) {
            $baseName = 'dbsis_sem' . $filters['semester'] . '_all_students_' . date('Ymd_His');
        }

        if ($format === 'csv') {
            $fh = fopen('php://temp', 'r+');
            fwrite($fh, "\xEF\xBB\xBF");
            fputcsv($fh, array_map([XlsxExporter::class, 'safeString'], $export['headers']));
            foreach ($export['all_rows'] as $row) {
                fputcsv($fh, array_map(fn($v) => (is_int($v) || is_float($v)) ? $v : XlsxExporter::safeString($v), $row));
            }
            rewind($fh);
            $csvData = stream_get_contents($fh);
            fclose($fh);

            return $this->response
                ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $baseName . '.csv"')
                ->setBody($csvData);
        }

        $binary = XlsxExporter::generateWorkbookBinary($export['sheets']);
        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $baseName . '.xlsx"')
            ->setHeader('Content-Length', (string)strlen($binary))
            ->setBody($binary);
    }

    public function delete()
    {
        $id = (int)$this->request->getPost('id');
        if ($id > 0) {
            $hasFin = $this->db->table('tbl_student_fees')->where('student_id', $id)->countAllResults()
                + $this->db->table('tbl_library_issues')->where('student_id', $id)->countAllResults();
            if ($hasFin > 0) {
                $this->setFlash('error', 'Cannot delete student with fee invoices or library loan records.');
            } else {
                $this->db->table('tbl_students')->where('id', $id)->delete();
                $this->setFlash('success', 'Student record deleted.');
            }
        }
        return redirect()->to(site_url('students'));
    }
}
