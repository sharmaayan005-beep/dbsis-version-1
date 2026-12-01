<?php

namespace App\Libraries;

use Config\Database;

class SemesterDatasetService
{
    public static function getCurrentAcademicTerm(): array
    {
        $db = Database::connect();
        try {
            $row = $db->table('tbl_academic_terms')
                ->select('id, term_code, academic_year, term_type')
                ->where('is_current', 1)
                ->orderBy('id', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();
            if ($row) {
                return $row;
            }
        } catch (\Throwable $e) {
            // Fallback gracefully
        }
        return [
            'id' => null,
            'term_code' => '2026-27-ODD',
            'academic_year' => '2026-27',
            'term_type' => 'Odd',
        ];
    }

    public static function syncStudentSemesterRecord(
        int $studentId,
        int $courseId,
        int $semester,
        ?string $academicYear = null,
        string $enrollmentStatus = 'Active',
        ?string $rollNo = null,
        ?string $startedAt = null
    ): void {
        if ($studentId < 1 || $courseId < 1 || $semester < 1) {
            return;
        }
        try {
            $db = Database::connect();
            $term = self::getCurrentAcademicTerm();
            $year = ($academicYear !== null && trim($academicYear) !== '')
                ? mb_substr(trim($academicYear), 0, 20)
                : (string)$term['academic_year'];
            $termId = ($year === (string)$term['academic_year'] && !empty($term['id'])) ? (int)$term['id'] : null;

            if (!in_array($enrollmentStatus, ['Active', 'Promoted', 'Detained', 'Completed', 'Dropped'], true)) {
                $enrollmentStatus = 'Active';
            }

            $sql = "
                INSERT INTO tbl_student_semesters
                    (student_id, course_id, semester, term_id, academic_year, roll_no_snapshot, enrollment_status, started_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    enrollment_status = VALUES(enrollment_status),
                    roll_no_snapshot = COALESCE(VALUES(roll_no_snapshot), roll_no_snapshot),
                    term_id = COALESCE(VALUES(term_id), term_id)
            ";
            $db->query($sql, [
                $studentId,
                $courseId,
                $semester,
                $termId,
                $year,
                $rollNo !== '' ? $rollNo : null,
                $enrollmentStatus,
                $startedAt ?: date('Y-m-d'),
            ]);
        } catch (\Throwable $e) {
            // Keep resilient
        }
    }

    public static function gradeToPoint(string $grade): float
    {
        return match (strtoupper(trim($grade))) {
            'A+' => 10.0,
            'A' => 9.0,
            'B+' => 8.0,
            'B' => 7.0,
            'C' => 6.0,
            'D' => 5.0,
            default => 0.0,
        };
    }

    /**
     * Backfill missing current-semester tracking rows idempotently (at most once per request).
     */
    public static function ensureStudentSemesterBackfill(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        try {
            $db = Database::connect();
            $term = self::getCurrentAcademicTerm();
            $db->query("
                INSERT IGNORE INTO tbl_student_semesters
                    (student_id, course_id, semester, term_id, academic_year, roll_no_snapshot, enrollment_status, started_at)
                SELECT st.id, st.course_id, st.current_semester, ?, ?, st.roll_no,
                       CASE WHEN st.status = 'Graduated' THEN 'Completed' WHEN st.status IN ('Inactive', 'Suspended') THEN 'Dropped' ELSE 'Active' END,
                       st.admission_date
                FROM tbl_students st
            ", [
                !empty($term['id']) ? (int)$term['id'] : null,
                (string)$term['academic_year'],
            ]);
        } catch (\Throwable $e) {
            // Keep resilient
        }
    }

    public static function getDataset(array $filters = [], array $scopes = []): array
    {
        $db = Database::connect();
        $canAttendance = (bool)($scopes['attendance'] ?? true);
        $canExams = (bool)($scopes['exams'] ?? true);
        $canFees = (bool)($scopes['fees'] ?? true);
        $canLibrary = (bool)($scopes['library'] ?? true);

        if (empty($filters['student_id'])) {
            self::ensureStudentSemesterBackfill();
        }

        $builder = $db->table('tbl_student_semesters ss')
            ->select("
                ss.id AS sem_record_id, ss.student_id, ss.course_id, ss.semester, ss.academic_year,
                ss.roll_no_snapshot, ss.enrollment_status, ss.attendance_pct_snapshot, ss.sgpa AS saved_sgpa,
                ss.started_at, ss.completed_at,
                st.admission_no, st.roll_no, st.fullname, st.email, st.phone, st.gender, st.dob,
                st.guardian_name, st.guardian_phone, st.admission_date, st.current_semester, st.status AS student_status,
                c.coursename, c.course_code, d.departmentname
            ")
            ->join('tbl_students st', 'ss.student_id = st.id')
            ->join('tbl_course c', 'ss.course_id = c.id')
            ->join('tbl_department d', 'st.department_id = d.id');

        if (!empty($filters['student_id']) && (int)$filters['student_id'] > 0) {
            $builder->where('ss.student_id', (int)$filters['student_id']);
        }
        if (!empty($filters['department_id']) && (int)$filters['department_id'] > 0) {
            $builder->where('st.department_id', (int)$filters['department_id']);
        }
        if (!empty($filters['course_id']) && (int)$filters['course_id'] > 0) {
            $builder->where('ss.course_id', (int)$filters['course_id']);
        }
        if (!empty($filters['semester']) && (int)$filters['semester'] > 0) {
            $builder->where('ss.semester', (int)$filters['semester']);
        }
        if (!empty($filters['academic_year'])) {
            $builder->where('ss.academic_year', trim((string)$filters['academic_year']));
        }
        if (!empty($filters['enrollment_status']) && in_array($filters['enrollment_status'], ['Active', 'Promoted', 'Detained', 'Completed', 'Dropped'], true)) {
            $builder->where('ss.enrollment_status', $filters['enrollment_status']);
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['Active', 'Inactive', 'Graduated', 'Suspended'], true)) {
            $builder->where('st.status', $filters['status']);
        }
        if (!empty($filters['search'])) {
            $termStr = trim((string)$filters['search']);
            $builder->groupStart()
                ->like('st.admission_no', $termStr)
                ->orLike('st.roll_no', $termStr)
                ->orLike('st.fullname', $termStr)
                ->orLike('st.email', $termStr)
                ->groupEnd();
        }

        $baseRows = $builder->orderBy('ss.semester', 'ASC')
            ->orderBy('c.coursename', 'ASC')
            ->orderBy("COALESCE(ss.roll_no_snapshot, st.roll_no, '')", 'ASC', false)
            ->orderBy('st.admission_no', 'ASC')
            ->orderBy('ss.academic_year', 'DESC')
            ->get()
            ->getResultArray();

        if (!$baseRows) {
            return [];
        }

        $stuIds = array_values(array_unique(array_map(fn($r) => (int)$r['student_id'], $baseRows)));

        $subCountMap = [];
        foreach ($db->query("SELECT course_id, semester, COUNT(*) AS cnt FROM tbl_subjects WHERE status = 'Active' GROUP BY course_id, semester")->getResultArray() as $sr) {
            $subCountMap[$sr['course_id'] . ':' . $sr['semester']] = (int)$sr['cnt'];
        }

        $attMap = [];
        if ($canAttendance) {
            $attRows = $db->table('tbl_attendance_records ar')
                ->select("
                    ar.student_id, sess.semester,
                    COUNT(ar.id) AS classes_held,
                    SUM(CASE WHEN ar.status IN ('Present', 'Late') THEN 1 ELSE 0 END) AS classes_attended,
                    SUM(CASE WHEN ar.status = 'Absent' THEN 1 ELSE 0 END) AS classes_absent
                ")
                ->join('tbl_attendance_sessions sess', 'ar.session_id = sess.id')
                ->whereIn('ar.student_id', $stuIds)
                ->groupBy('ar.student_id, sess.semester')
                ->get()
                ->getResultArray();
            foreach ($attRows as $ar) {
                $held = (int)$ar['classes_held'];
                $att = (int)$ar['classes_attended'];
                $attMap[$ar['student_id'] . ':' . $ar['semester']] = [
                    'classes_held' => $held,
                    'classes_attended' => $att,
                    'classes_absent' => (int)$ar['classes_absent'],
                    'attendance_pct' => $held > 0 ? round(($att / $held) * 100, 1) : 0.0,
                ];
            }
        }

        $examMap = [];
        if ($canExams) {
            $exRows = $db->table('tbl_exam_results er')
                ->select('er.student_id, e.semester, er.marks_obtained, er.grade, er.result_status, sub.credits, COALESCE(es.max_marks, sub.max_marks) AS max_marks')
                ->join('tbl_exams e', 'er.exam_id = e.id')
                ->join('tbl_subjects sub', 'er.subject_id = sub.id')
                ->join('tbl_exam_schedules es', 'es.exam_id = er.exam_id AND es.subject_id = er.subject_id', 'left')
                ->whereIn('er.student_id', $stuIds)
                ->get()
                ->getResultArray();
            foreach ($exRows as $er) {
                $key = $er['student_id'] . ':' . $er['semester'];
                if (!isset($examMap[$key])) {
                    $examMap[$key] = ['exam_papers' => 0, 'passed' => 0, 'failed' => 0, 'marks_obtained' => 0.0, 'max_marks' => 0.0, 'credit_sum' => 0.0, 'weighted_gp' => 0.0];
                }
                $examMap[$key]['exam_papers']++;
                if ($er['result_status'] === 'Pass') {
                    $examMap[$key]['passed']++;
                } else {
                    $examMap[$key]['failed']++;
                }
                $examMap[$key]['marks_obtained'] += (float)$er['marks_obtained'];
                $examMap[$key]['max_marks'] += (float)$er['max_marks'];
                $cred = max(0.0, (float)$er['credits']);
                $examMap[$key]['credit_sum'] += $cred;
                $examMap[$key]['weighted_gp'] += $cred * self::gradeToPoint((string)$er['grade']);
            }
        }

        $feeMap = [];
        $receiptMap = [];
        if ($canFees) {
            $feeRows = $db->table('tbl_student_fees sf')
                ->select("
                    sf.student_id, sf.semester,
                    COALESCE(SUM(CASE WHEN sf.status NOT IN ('Waived', 'Cancelled') THEN sf.net_amount ELSE 0 END), 0) AS billed,
                    COALESCE(SUM(CASE WHEN sf.status NOT IN ('Waived', 'Cancelled') THEN sf.paid_amount ELSE 0 END), 0) AS paid,
                    COALESCE(SUM(CASE WHEN sf.status IN ('Pending', 'Partial') AND sf.net_amount > sf.paid_amount THEN (sf.net_amount - sf.paid_amount) ELSE 0 END), 0) AS balance
                ")
                ->whereIn('sf.student_id', $stuIds)
                ->groupBy('sf.student_id, sf.semester')
                ->get()
                ->getResultArray();
            foreach ($feeRows as $fr) {
                $billed = round((float)$fr['billed'], 2);
                $paid = round((float)$fr['paid'], 2);
                $bal = round((float)$fr['balance'], 2);
                $feeMap[$fr['student_id'] . ':' . $fr['semester']] = [
                    'fees_billed' => $billed,
                    'fees_paid' => $paid,
                    'fees_balance' => $bal,
                    'fee_status' => $billed <= 0 ? 'Unbilled' : ($bal <= 0 ? 'Paid' : ($paid > 0 ? 'Partial' : 'Pending')),
                ];
            }

            $rcptRows = $db->table('tbl_fee_payments p')
                ->select('p.student_id, sf.semester, p.receipt_no')
                ->join('tbl_student_fees sf', 'p.student_fee_id = sf.id')
                ->whereIn('p.student_id', $stuIds)
                ->orderBy('p.payment_date', 'DESC')
                ->orderBy('p.id', 'DESC')
                ->get()
                ->getResultArray();
            foreach ($rcptRows as $rr) {
                $key = $rr['student_id'] . ':' . $rr['semester'];
                if (!isset($receiptMap[$key])) {
                    $receiptMap[$key] = $rr['receipt_no'];
                }
            }
        }

        $libMap = [];
        if ($canLibrary) {
            $libRows = $db->table('tbl_library_issues')
                ->select("
                    student_id,
                    SUM(CASE WHEN status = 'Issued' THEN 1 ELSE 0 END) AS active_loans,
                    SUM(CASE WHEN status = 'Issued' AND due_date < CURDATE() THEN 1 ELSE 0 END) AS overdue_loans,
                    COALESCE(SUM(fine_amount), 0) AS fines
                ")
                ->where('borrower_type', 'Student')
                ->whereIn('student_id', $stuIds)
                ->groupBy('student_id')
                ->get()
                ->getResultArray();
            foreach ($libRows as $lr) {
                $libMap[(int)$lr['student_id']] = [
                    'active_loans' => (int)$lr['active_loans'],
                    'overdue_loans' => (int)$lr['overdue_loans'],
                    'library_fines' => round((float)$lr['fines'], 2),
                ];
            }
        }

        $result = [];
        foreach ($baseRows as $row) {
            $sid = (int)$row['student_id'];
            $cid = (int)$row['course_id'];
            $sem = (int)$row['semester'];
            $k = $sid . ':' . $sem;

            $att = $attMap[$k] ?? ['classes_held' => 0, 'classes_attended' => 0, 'classes_absent' => 0, 'attendance_pct' => null];
            if ($att['attendance_pct'] === null && $row['attendance_pct_snapshot'] !== null) {
                $att['attendance_pct'] = round((float)$row['attendance_pct_snapshot'], 1);
            }

            $ex = $examMap[$k] ?? null;
            $examPct = ($ex && $ex['max_marks'] > 0) ? round(($ex['marks_obtained'] / $ex['max_marks']) * 100, 1) : null;
            $sgpa = ($ex && $ex['credit_sum'] > 0)
                ? round($ex['weighted_gp'] / $ex['credit_sum'], 2)
                : ($row['saved_sgpa'] !== null ? round((float)$row['saved_sgpa'], 2) : null);

            $fee = $feeMap[$k] ?? ['fees_billed' => 0.0, 'fees_paid' => 0.0, 'fees_balance' => 0.0, 'fee_status' => 'Unbilled'];
            $lib = $libMap[$sid] ?? ['active_loans' => 0, 'overdue_loans' => 0, 'library_fines' => 0.0];

            $row['subjects_count'] = $subCountMap[$cid . ':' . $sem] ?? 0;
            $row['classes_held'] = $att['classes_held'];
            $row['classes_attended'] = $att['classes_attended'];
            $row['classes_absent'] = $att['classes_absent'];
            $row['attendance_pct'] = $att['attendance_pct'];
            $row['exam_papers'] = $ex ? $ex['exam_papers'] : 0;
            $row['exam_passed'] = $ex ? $ex['passed'] : 0;
            $row['exam_failed'] = $ex ? $ex['failed'] : 0;
            $row['marks_obtained'] = $ex ? round($ex['marks_obtained'], 2) : 0.0;
            $row['max_marks'] = $ex ? round($ex['max_marks'], 2) : 0.0;
            $row['exam_pct'] = $examPct;
            $row['sgpa'] = $sgpa;
            $row['fees_billed'] = $fee['fees_billed'];
            $row['fees_paid'] = $fee['fees_paid'];
            $row['fees_balance'] = $fee['fees_balance'];
            $row['fee_status'] = $fee['fee_status'];
            $row['last_receipt_no'] = $receiptMap[$k] ?? '';
            $row['active_loans'] = $lib['active_loans'];
            $row['overdue_loans'] = $lib['overdue_loans'];
            $row['library_fines'] = $lib['library_fines'];

            $result[] = $row;
        }

        return $result;
    }

    public static function buildExportColumnsAndRows(array $dataset, array $scopes): array
    {
        $canAttendance = (bool)($scopes['attendance'] ?? true);
        $canExams = (bool)($scopes['exams'] ?? true);
        $canFees = (bool)($scopes['fees'] ?? true);
        $canLibrary = (bool)($scopes['library'] ?? true);

        $headers = [
            'Admission No', 'Roll No', 'Full Name', 'Email', 'Phone', 'Gender', 'DOB',
            'Guardian Name', 'Guardian Phone', 'Department', 'Course', 'Academic Year',
            'Semester', 'Subjects In Sem', 'Term Status', 'Student Status',
        ];
        if ($canAttendance) {
            array_push($headers, 'Classes Held', 'Classes Attended', 'Classes Absent', 'Attendance %');
        }
        if ($canExams) {
            array_push($headers, 'Exam Papers', 'Passed', 'Failed / AB', 'Marks Obtained', 'Max Marks', 'Exam %', 'SGPA');
        }
        if ($canFees) {
            array_push($headers, 'Fees Billed (INR)', 'Fees Paid (INR)', 'Pending Balance (INR)', 'Fee Status', 'Last Receipt #');
        }
        if ($canLibrary) {
            array_push($headers, 'Active Book Loans', 'Overdue Books', 'Library Fines (INR)');
        }

        $allRows = [];
        $bySemester = [];
        $summaryStats = [];

        foreach ($dataset as $r) {
            $sem = (int)$r['semester'];
            if (!isset($summaryStats[$sem])) {
                $summaryStats[$sem] = [
                    'students' => [], 'courses' => [], 'active' => 0, 'promoted' => 0, 'completed' => 0, 'dropped_detained' => 0,
                    'att_sum' => 0.0, 'att_n' => 0, 'exam_pct_sum' => 0.0, 'exam_pct_n' => 0, 'sgpa_sum' => 0.0, 'sgpa_n' => 0,
                    'billed' => 0.0, 'paid' => 0.0, 'balance' => 0.0,
                ];
            }
            $summaryStats[$sem]['students'][(int)$r['student_id']] = true;
            $summaryStats[$sem]['courses'][(int)$r['course_id']] = true;
            match ((string)$r['enrollment_status']) {
                'Active' => $summaryStats[$sem]['active']++,
                'Promoted' => $summaryStats[$sem]['promoted']++,
                'Completed' => $summaryStats[$sem]['completed']++,
                default => $summaryStats[$sem]['dropped_detained']++,
            };
            if ($canAttendance && $r['attendance_pct'] !== null) {
                $summaryStats[$sem]['att_sum'] += (float)$r['attendance_pct'];
                $summaryStats[$sem]['att_n']++;
            }
            if ($canExams) {
                if ($r['exam_pct'] !== null) {
                    $summaryStats[$sem]['exam_pct_sum'] += (float)$r['exam_pct'];
                    $summaryStats[$sem]['exam_pct_n']++;
                }
                if ($r['sgpa'] !== null) {
                    $summaryStats[$sem]['sgpa_sum'] += (float)$r['sgpa'];
                    $summaryStats[$sem]['sgpa_n']++;
                }
            }
            if ($canFees) {
                $summaryStats[$sem]['billed'] += (float)$r['fees_billed'];
                $summaryStats[$sem]['paid'] += (float)$r['fees_paid'];
                $summaryStats[$sem]['balance'] += (float)$r['fees_balance'];
            }

            $line = [
                (string)$r['admission_no'],
                (string)($r['roll_no_snapshot'] ?: ($r['roll_no'] ?? '')),
                (string)$r['fullname'],
                (string)$r['email'],
                (string)($r['phone'] ?? ''),
                (string)($r['gender'] ?? ''),
                (string)($r['dob'] ?? ''),
                (string)($r['guardian_name'] ?? ''),
                (string)($r['guardian_phone'] ?? ''),
                (string)$r['departmentname'],
                (string)$r['coursename'],
                (string)$r['academic_year'],
                $sem,
                (int)$r['subjects_count'],
                (string)$r['enrollment_status'],
                (string)$r['student_status'],
            ];
            if ($canAttendance) {
                array_push($line, (int)$r['classes_held'], (int)$r['classes_attended'], (int)$r['classes_absent'], $r['attendance_pct'] !== null ? (float)$r['attendance_pct'] : '');
            }
            if ($canExams) {
                array_push($line, (int)$r['exam_papers'], (int)$r['exam_passed'], (int)$r['exam_failed'], (float)$r['marks_obtained'], (float)$r['max_marks'], $r['exam_pct'] !== null ? (float)$r['exam_pct'] : '', $r['sgpa'] !== null ? (float)$r['sgpa'] : '');
            }
            if ($canFees) {
                array_push($line, (float)$r['fees_billed'], (float)$r['fees_paid'], (float)$r['fees_balance'], (string)$r['fee_status'], (string)$r['last_receipt_no']);
            }
            if ($canLibrary) {
                array_push($line, (int)$r['active_loans'], (int)$r['overdue_loans'], (float)$r['library_fines']);
            }

            $allRows[] = $line;
            $bySemester[$sem][] = $line;
        }

        ksort($summaryStats);
        ksort($bySemester);

        $summaryHeaders = ['Semester', 'Enrolled Students', 'Courses', 'Active', 'Promoted', 'Completed', 'Dropped / Detained'];
        if ($canAttendance) {
            $summaryHeaders[] = 'Avg Attendance %';
        }
        if ($canExams) {
            array_push($summaryHeaders, 'Avg Exam %', 'Avg SGPA');
        }
        if ($canFees) {
            array_push($summaryHeaders, 'Total Billed (INR)', 'Total Paid (INR)', 'Total Balance (INR)');
        }

        $summaryRows = [];
        foreach ($summaryStats as $semNum => $stData) {
            $sRow = ['Semester ' . $semNum, count($stData['students']), count($stData['courses']), $stData['active'], $stData['promoted'], $stData['completed'], $stData['dropped_detained']];
            if ($canAttendance) {
                $sRow[] = $stData['att_n'] > 0 ? round($stData['att_sum'] / $stData['att_n'], 1) : '';
            }
            if ($canExams) {
                $sRow[] = $stData['exam_pct_n'] > 0 ? round($stData['exam_pct_sum'] / $stData['exam_pct_n'], 1) : '';
                $sRow[] = $stData['sgpa_n'] > 0 ? round($stData['sgpa_sum'] / $stData['sgpa_n'], 2) : '';
            }
            if ($canFees) {
                array_push($sRow, round($stData['billed'], 2), round($stData['paid'], 2), round($stData['balance'], 2));
            }
            $summaryRows[] = $sRow;
        }

        $sheets = [
            ['title' => 'Semester Summary', 'headers' => $summaryHeaders, 'rows' => $summaryRows],
        ];
        foreach ($bySemester as $semNum => $sRows) {
            $sheets[] = ['title' => 'Semester ' . $semNum, 'headers' => $headers, 'rows' => $sRows];
        }
        $sheets[] = ['title' => 'All Semesters', 'headers' => $headers, 'rows' => $allRows];

        return ['headers' => $headers, 'all_rows' => $allRows, 'sheets' => $sheets];
    }
}
