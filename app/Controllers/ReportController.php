<?php

namespace App\Controllers;

class ReportController extends BaseController
{
    private static function csvSafeCell($value): string
    {
        $str = (string)($value ?? '');
        if ($str !== '' && preg_match('/^[\s\x00]*[=+\-@\t\r]/', $str)) {
            return "'" . $str;
        }
        return $str;
    }

    public function index()
    {
        $tab = trim((string)($this->request->getGet('tab') ?: 'overview'));
        if (!in_array($tab, ['overview', 'academic', 'finance', 'library'], true)) $tab = 'overview';
        $courseId = (int)$this->request->getGet('course_id');
        $dateFrom = trim((string)$this->request->getGet('date_from'));
        $dateTo = trim((string)$this->request->getGet('date_to'));
        if ($dateFrom !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) $dateFrom = '';
        if ($dateTo !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) $dateTo = '';

        $courses = $this->db->table('tbl_course')->orderBy('coursename', 'ASC')->get()->getResultArray();
        $stuKpi = $this->db->query("SELECT COUNT(*) AS total_students, SUM(CASE WHEN status='Active' THEN 1 ELSE 0 END) AS active_students FROM tbl_students")->getRowArray() ?? [];
        $feeKpi = $this->db->query("SELECT COALESCE(SUM(CASE WHEN status NOT IN ('Waived','Cancelled') THEN net_amount ELSE 0 END),0) AS total_billed, COALESCE(SUM(CASE WHEN status NOT IN ('Waived','Cancelled') THEN paid_amount ELSE 0 END),0) AS total_collected, COALESCE(SUM(CASE WHEN status IN ('Pending','Partial') AND net_amount > paid_amount THEN (net_amount - paid_amount) ELSE 0 END),0) AS pending_dues FROM tbl_student_fees")->getRowArray() ?? [];
        $attKpi = $this->db->query("SELECT COUNT(*) AS total_records, SUM(CASE WHEN status IN ('Present','Late') THEN 1 ELSE 0 END) AS attended_records FROM tbl_attendance_records")->getRowArray() ?? [];
        $attPct = ((int)($attKpi['total_records'] ?? 0)) > 0 ? round(((int)$attKpi['attended_records'] / (int)$attKpi['total_records']) * 100, 1) : 0.0;
        $libKpi = $this->db->query("SELECT SUM(CASE WHEN status='Issued' THEN 1 ELSE 0 END) AS issued_count, SUM(CASE WHEN status='Issued' AND due_date < CURDATE() THEN 1 ELSE 0 END) AS overdue_count FROM tbl_library_issues")->getRowArray() ?? [];

        $courseWhere = $courseId > 0 ? "WHERE c.id = ?" : "";
        $courseParams = $courseId > 0 ? [$courseId] : [];
        $admissionsRows = $this->db->query("SELECT c.id, c.coursename, d.departmentname, COUNT(st.id) AS total_enrolled, SUM(CASE WHEN st.status='Active' THEN 1 ELSE 0 END) AS active_cnt, SUM(CASE WHEN st.status='Graduated' THEN 1 ELSE 0 END) AS grad_cnt FROM tbl_course c LEFT JOIN tbl_department d ON c.departmentid = d.id LEFT JOIN tbl_students st ON st.course_id = c.id $courseWhere GROUP BY c.id, c.coursename, d.departmentname ORDER BY total_enrolled DESC, c.coursename ASC", $courseParams)->getResultArray();

        $lowAttendanceRows = [];
        $examSummaryRows = [];
        if ($tab === 'academic' || $tab === 'overview') {
            $ab = $this->db->table('tbl_attendance_records ar')
                ->select("st.id, st.admission_no, st.fullname, st.current_semester, c.coursename, COUNT(ar.id) AS total_classes, SUM(CASE WHEN ar.status IN ('Present','Late') THEN 1 ELSE 0 END) AS attended_classes, ROUND((SUM(CASE WHEN ar.status IN ('Present','Late') THEN 1 ELSE 0 END)/COUNT(ar.id))*100,1) AS pct")
                ->join('tbl_attendance_sessions s', 'ar.session_id = s.id')
                ->join('tbl_students st', 'ar.student_id = st.id')
                ->join('tbl_course c', 'st.course_id = c.id')
                ->where('st.status', 'Active');
            if ($courseId > 0) $ab->where('st.course_id', $courseId);
            if ($dateFrom !== '') $ab->where('s.attendance_date >=', $dateFrom);
            if ($dateTo !== '') $ab->where('s.attendance_date <=', $dateTo);
            $lowAttendanceRows = $ab->groupBy('st.id, st.admission_no, st.fullname, st.current_semester, c.coursename')->having('total_classes >', 0)->having('pct <', 75.0)->orderBy('pct', 'ASC')->limit(25)->get()->getResultArray();

            $exWhere = $courseId > 0 ? "WHERE e.course_id = ?" : "";
            $examSummaryRows = $this->db->query("SELECT e.id, e.exam_name, e.exam_type, e.semester, e.status, c.coursename, COUNT(er.id) AS entries, SUM(CASE WHEN er.result_status='Pass' THEN 1 ELSE 0 END) AS pass_cnt, SUM(CASE WHEN er.result_status='Fail' THEN 1 ELSE 0 END) AS fail_cnt FROM tbl_exams e INNER JOIN tbl_course c ON e.course_id = c.id LEFT JOIN tbl_exam_results er ON er.exam_id = e.id $exWhere GROUP BY e.id, e.exam_name, e.exam_type, e.semester, e.status, c.coursename ORDER BY e.start_date DESC LIMIT 15", $courseParams)->getResultArray();
        }

        $financeCourseRows = [];
        $paymentMethodRows = [];
        if ($tab === 'finance' || $tab === 'overview') {
            $financeCourseRows = $this->db->query("SELECT c.coursename, COUNT(sf.id) AS invoice_cnt, COALESCE(SUM(CASE WHEN sf.status NOT IN ('Waived','Cancelled') THEN sf.net_amount ELSE 0 END),0) AS net_billed, COALESCE(SUM(CASE WHEN sf.status NOT IN ('Waived','Cancelled') THEN sf.paid_amount ELSE 0 END),0) AS collected, COALESCE(SUM(CASE WHEN sf.status IN ('Pending','Partial') AND sf.net_amount > sf.paid_amount THEN (sf.net_amount - sf.paid_amount) ELSE 0 END),0) AS pending_due FROM tbl_course c LEFT JOIN tbl_student_fees sf ON sf.course_id = c.id $courseWhere GROUP BY c.id, c.coursename ORDER BY net_billed DESC", $courseParams)->getResultArray();
            $pb = $this->db->table('tbl_fee_payments p')->select('p.payment_method, COUNT(*) AS tx_count, COALESCE(SUM(p.amount_paid),0) AS total_paid')->join('tbl_student_fees sf', 'p.student_fee_id = sf.id');
            if ($courseId > 0) $pb->where('sf.course_id', $courseId);
            if ($dateFrom !== '') $pb->where('p.payment_date >=', $dateFrom);
            if ($dateTo !== '') $pb->where('p.payment_date <=', $dateTo);
            $paymentMethodRows = $pb->groupBy('p.payment_method')->orderBy('total_paid', 'DESC')->get()->getResultArray();
        }

        $topBooks = [];
        if ($tab === 'library' || $tab === 'overview') {
            $topBooks = $this->db->query("SELECT b.id, b.accession_code, b.title, b.author, b.category, b.available_copies, b.total_copies, COUNT(i.id) AS total_borrows, SUM(CASE WHEN i.status='Issued' THEN 1 ELSE 0 END) AS active_borrows FROM tbl_library_books b LEFT JOIN tbl_library_issues i ON i.book_id = b.id GROUP BY b.id, b.accession_code, b.title, b.author, b.category, b.available_copies, b.total_copies ORDER BY total_borrows DESC LIMIT 12")->getResultArray();
        }

        $exportQs = http_build_query(array_filter(['course_id' => $courseId ?: null, 'date_from' => $dateFrom ?: null, 'date_to' => $dateTo ?: null], fn($v) => $v !== null));
        $exportSuffix = $exportQs !== '' ? ('&' . $exportQs) : '';

        return view('reports/index', [
            'pageTitle' => 'Executive Reports & Exports',
            'pageSubtitle' => 'Consolidated analytics across enrollment, attendance, examinations, finance, and library.',
            'pageActions' => '<a href="' . site_url('students/semester-report') . '" class="erp-btn erp-btn-secondary">' . erpIcon('layers', 14) . '<span>Semester Excel Export</span></a>',
            'tab' => $tab, 'courseId' => $courseId, 'dateFrom' => $dateFrom, 'dateTo' => $dateTo,
            'courses' => $courses, 'stuKpi' => $stuKpi, 'feeKpi' => $feeKpi, 'attPct' => $attPct, 'libKpi' => $libKpi,
            'admissionsRows' => $admissionsRows, 'lowAttendanceRows' => $lowAttendanceRows, 'examSummaryRows' => $examSummaryRows,
            'financeCourseRows' => $financeCourseRows, 'paymentMethodRows' => $paymentMethodRows, 'topBooks' => $topBooks,
            'exportSuffix' => $exportSuffix,
        ]);
    }

    public function export()
    {
        $type = trim((string)($this->request->getGet('type') ?: 'students'));
        $allowedTypes = ['students', 'attendance_low', 'exam_results', 'fees_dues', 'fees_payments', 'library_issues'];
        if (!in_array($type, $allowedTypes, true)) {
            return $this->response->setStatusCode(400)->setBody('Invalid export report type.');
        }

        $courseId = (int)$this->request->getGet('course_id');
        $dateFrom = trim((string)$this->request->getGet('date_from'));
        $dateTo = trim((string)$this->request->getGet('date_to'));

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");
        $writeRow = static fn(array $cols) => fputcsv($fh, array_map([self::class, 'csvSafeCell'], $cols));

        if ($type === 'students') {
            $writeRow(['Admission No', 'Roll No', 'Full Name', 'Email', 'Phone', 'Department', 'Course', 'Semester', 'Admission Date', 'Status']);
            $b = $this->db->table('tbl_students st')->select('st.admission_no, st.roll_no, st.fullname, st.email, st.phone, d.departmentname, c.coursename, st.current_semester, st.admission_date, st.status')->join('tbl_department d', 'st.department_id = d.id')->join('tbl_course c', 'st.course_id = c.id');
            if ($courseId > 0) $b->where('st.course_id', $courseId);
            foreach ($b->orderBy('st.id', 'DESC')->get()->getResultArray() as $r) $writeRow(array_values($r));
        } elseif ($type === 'attendance_low') {
            $writeRow(['Admission No', 'Student Name', 'Course', 'Semester', 'Classes Attended', 'Total Classes', 'Attendance %']);
            $b = $this->db->table('tbl_attendance_records ar')->select("st.admission_no, st.fullname, c.coursename, st.current_semester, SUM(CASE WHEN ar.status IN ('Present','Late') THEN 1 ELSE 0 END) AS attended, COUNT(ar.id) AS total_classes, ROUND((SUM(CASE WHEN ar.status IN ('Present','Late') THEN 1 ELSE 0 END)/COUNT(ar.id))*100,1) AS pct")->join('tbl_attendance_sessions s', 'ar.session_id = s.id')->join('tbl_students st', 'ar.student_id = st.id')->join('tbl_course c', 'st.course_id = c.id')->where('st.status', 'Active');
            if ($courseId > 0) $b->where('st.course_id', $courseId);
            if ($dateFrom !== '') $b->where('s.attendance_date >=', $dateFrom);
            if ($dateTo !== '') $b->where('s.attendance_date <=', $dateTo);
            foreach ($b->groupBy('st.id, st.admission_no, st.fullname, c.coursename, st.current_semester')->having('total_classes >', 0)->having('pct <', 75.0)->orderBy('pct', 'ASC')->get()->getResultArray() as $r) $writeRow(array_values($r));
        } elseif ($type === 'exam_results') {
            $writeRow(['Exam Name', 'Course', 'Semester', 'Admission No', 'Student Name', 'Subject Code', 'Subject Name', 'Marks Obtained', 'Absent', 'Grade', 'Result Status']);
            $b = $this->db->table('tbl_exam_results er')->select('e.exam_name, c.coursename, e.semester, st.admission_no, st.fullname, sub.subject_code, sub.subject_name, er.marks_obtained, er.is_absent, er.grade, er.result_status')->join('tbl_exams e', 'er.exam_id = e.id')->join('tbl_course c', 'e.course_id = c.id')->join('tbl_students st', 'er.student_id = st.id')->join('tbl_subjects sub', 'er.subject_id = sub.id');
            if ($courseId > 0) $b->where('e.course_id', $courseId);
            foreach ($b->orderBy('e.start_date', 'DESC')->get()->getResultArray() as $r) $writeRow(array_values($r));
        } elseif ($type === 'fees_dues') {
            $writeRow(['Invoice No', 'Admission No', 'Student Name', 'Course', 'Semester', 'Academic Year', 'Fee Title', 'Net Amount', 'Paid Amount', 'Balance Due', 'Due Date', 'Status']);
            $b = $this->db->table('tbl_student_fees sf')->select('sf.invoice_no, st.admission_no, st.fullname, c.coursename, sf.semester, sf.academic_year, sf.fee_title, sf.net_amount, sf.paid_amount, (sf.net_amount - sf.paid_amount) AS balance, sf.due_date, sf.status')->join('tbl_students st', 'sf.student_id = st.id')->join('tbl_course c', 'sf.course_id = c.id')->whereIn('sf.status', ['Pending', 'Partial'])->where('sf.net_amount > sf.paid_amount', null, false);
            if ($courseId > 0) $b->where('sf.course_id', $courseId);
            foreach ($b->orderBy('sf.due_date', 'ASC')->get()->getResultArray() as $r) $writeRow(array_values($r));
        } elseif ($type === 'fees_payments') {
            $writeRow(['Receipt No', 'Payment Date', 'Admission No', 'Student Name', 'Course', 'Invoice No', 'Fee Title', 'Method', 'Reference', 'Amount Paid', 'Received By']);
            $b = $this->db->table('tbl_fee_payments p')->select('p.receipt_no, p.payment_date, st.admission_no, st.fullname, c.coursename, sf.invoice_no, sf.fee_title, p.payment_method, p.transaction_ref, p.amount_paid, p.received_by_name')->join('tbl_student_fees sf', 'p.student_fee_id = sf.id')->join('tbl_students st', 'p.student_id = st.id')->join('tbl_course c', 'sf.course_id = c.id');
            if ($courseId > 0) $b->where('sf.course_id', $courseId);
            if ($dateFrom !== '') $b->where('p.payment_date >=', $dateFrom);
            if ($dateTo !== '') $b->where('p.payment_date <=', $dateTo);
            foreach ($b->orderBy('p.payment_date', 'DESC')->get()->getResultArray() as $r) $writeRow(array_values($r));
        } elseif ($type === 'library_issues') {
            $writeRow(['Issue No', 'Accession Code', 'Book Title', 'Borrower Type', 'Borrower Name', 'Issue Date', 'Due Date', 'Return Date', 'Fine Amount', 'Fine Paid', 'Status']);
            $b = $this->db->table('tbl_library_issues i')->select("i.issue_no, b.accession_code, b.title, i.borrower_type, COALESCE(st.fullname, f.fullname) AS borrower_name, i.issue_date, i.due_date, i.return_date, i.fine_amount, CASE WHEN i.fine_paid=1 THEN 'Yes' ELSE 'No' END AS fine_paid_label, i.status", false)->join('tbl_library_books b', 'i.book_id = b.id')->join('tbl_students st', 'i.student_id = st.id', 'left')->join('tbl_faculty f', 'i.faculty_id = f.id', 'left');
            if ($dateFrom !== '') $b->where('i.issue_date >=', $dateFrom);
            if ($dateTo !== '') $b->where('i.issue_date <=', $dateTo);
            foreach ($b->orderBy('i.id', 'DESC')->get()->getResultArray() as $r) $writeRow(array_values($r));
        }

        rewind($fh);
        $csvData = stream_get_contents($fh);
        fclose($fh);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="dbsis_' . $type . '_' . date('Ymd_His') . '.csv"')
            ->setBody($csvData);
    }
}
