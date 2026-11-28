<?php

namespace App\Controllers;

class SubjectController extends BaseController
{
    public function index()
    {
        $canManage = has_permission('subject.manage');

        if ($this->request->getMethod() === 'POST' && $canManage && $this->request->getPost('action') === 'assign_faculty') {
            $returnQs = trim((string)$this->request->getPost('return_qs'));
            $redirectTarget = 'subjects' . ($returnQs !== '' ? ('?' . ltrim($returnQs, '?')) : '');

            $subId = (int)$this->request->getPost('subject_id');
            $rawFac = trim((string)$this->request->getPost('faculty_id'));
            $facId = $rawFac !== '' ? (int)$rawFac : null;

            $subRow = $this->db->table('tbl_subjects')->where('id', $subId)->get()->getRowArray();
            if (!$subRow) {
                $this->setFlash('error', 'Subject not found.');
                return redirect()->to(site_url($redirectTarget));
            }

            $facName = 'Unassigned';
            if ($facId !== null) {
                $facRow = $this->db->table('tbl_faculty')->where(['id' => $facId, 'status' => 'Active'])->get()->getRowArray();
                if (!$facRow) {
                    $this->setFlash('error', 'Please select an active faculty member.');
                    return redirect()->to(site_url($redirectTarget));
                }
                $facName = $facRow['fullname'];
            }

            $this->db->transStart();
            $this->db->table('tbl_subjects')->where('id', $subId)->update(['faculty_id' => $facId]);
            if ($facId !== null) {
                $this->db->table('tbl_faculty_courses')->ignore(true)->insert(['faculty_id' => $facId, 'course_id' => (int)$subRow['course_id']]);
            }
            $this->db->transComplete();
            $this->setFlash('success', "Subject {$subRow['subject_code']} ({$subRow['subject_name']}) assigned to {$facName}.");
            return redirect()->to(site_url($redirectTarget));
        }

        $search = trim((string)$this->request->getGet('search'));
        $courseFilter = trim((string)$this->request->getGet('course_id'));
        $semesterFilter = trim((string)$this->request->getGet('semester'));
        $facultyFilter = trim((string)$this->request->getGet('faculty_id'));
        $statusFilter = trim((string)$this->request->getGet('status'));

        $summary = $this->db->query("
            SELECT COUNT(*) AS total_subjects,
                   SUM(CASE WHEN status='Active' THEN 1 ELSE 0 END) AS active_subjects,
                   SUM(CASE WHEN subject_type='Theory' THEN 1 ELSE 0 END) AS theory_subjects,
                   SUM(CASE WHEN subject_type IN ('Practical','Elective') THEN 1 ELSE 0 END) AS other_subjects
            FROM tbl_subjects
        ")->getRowArray() ?? [];

        $builder = $this->db->table('tbl_subjects s')
            ->select('s.*, c.coursename, f.fullname AS faculty_name')
            ->join('tbl_course c', 's.course_id = c.id')
            ->join('tbl_faculty f', 's.faculty_id = f.id', 'left');

        if ($search !== '') {
            $builder->groupStart()->like('s.subject_code', $search)->orLike('s.subject_name', $search)->orLike('c.coursename', $search)->groupEnd();
        }
        if ($courseFilter !== '' && ctype_digit($courseFilter)) $builder->where('s.course_id', (int)$courseFilter);
        if ($semesterFilter !== '' && ctype_digit($semesterFilter)) $builder->where('s.semester', (int)$semesterFilter);
        if ($facultyFilter !== '' && ctype_digit($facultyFilter)) $builder->where('s.faculty_id', (int)$facultyFilter);
        if (in_array($statusFilter, ['Active', 'Inactive'], true)) $builder->where('s.status', $statusFilter);

        $subjects = $builder->orderBy('c.coursename', 'ASC')->orderBy('s.semester', 'ASC')->orderBy('s.subject_code', 'ASC')->get()->getResultArray();
        $courses = $this->db->table('tbl_course')->orderBy('coursename', 'ASC')->get()->getResultArray();
        $facultyList = $this->db->table('tbl_faculty')->orderBy('fullname', 'ASC')->get()->getResultArray();
        $activeFaculty = $this->db->table('tbl_faculty')->where('status', 'Active')->orderBy('fullname', 'ASC')->get()->getResultArray();

        $pageActions = $canManage ? '<a href="' . site_url('subjects/add') . '" class="erp-btn">' . erpIcon('plus', 15) . '<span>Add Subject</span></a>' : '';

        return view('subjects/list', [
            'pageTitle' => 'Subjects',
            'pageSubtitle' => 'Manage course curriculum, semester subjects, credits, and faculty allocations.',
            'pageActions' => $pageActions,
            'summary' => $summary,
            'subjects' => $subjects,
            'courses' => $courses,
            'facultyList' => $facultyList,
            'activeFaculty' => $activeFaculty,
            'search' => $search,
            'courseFilter' => $courseFilter,
            'semesterFilter' => $semesterFilter,
            'facultyFilter' => $facultyFilter,
            'statusFilter' => $statusFilter,
            'canManage' => $canManage,
        ]);
    }

    public function add()
    {
        $courses = $this->db->table('tbl_course')->where('status', 'Active')->orderBy('coursename', 'ASC')->get()->getResultArray();
        $facultyList = $this->db->table('tbl_faculty')->where('status', 'Active')->orderBy('fullname', 'ASC')->get()->getResultArray();
        $error = '';
        $form = [
            'subject_code' => '',
            'subject_name' => '',
            'course_id' => (string)$this->request->getGet('course_id'),
            'semester' => (string)($this->request->getGet('semester') ?: '1'),
            'credits' => '4.0',
            'subject_type' => 'Theory',
            'faculty_id' => '',
            'max_marks' => '100',
            'pass_marks' => '40',
            'status' => 'Active',
        ];

        if ($this->request->getMethod() === 'POST') {
            foreach (array_keys($form) as $k) {
                $form[$k] = trim((string)$this->request->getPost($k));
            }
            $form['subject_code'] = strtoupper($form['subject_code']);
            $courseId = (int)$form['course_id'];
            $semester = (int)$form['semester'];
            $facultyId = $form['faculty_id'] !== '' ? (int)$form['faculty_id'] : null;
            $maxMarks = (int)$form['max_marks'];
            $passMarks = (int)$form['pass_marks'];
            $courseRow = $this->db->table('tbl_course')->where(['id' => $courseId, 'status' => 'Active'])->get()->getRowArray();

            if ($form['subject_code'] === '' || mb_strlen($form['subject_code']) > 30) {
                $error = 'Subject code is required (max 30 characters).';
            } elseif ($form['subject_name'] === '' || mb_strlen($form['subject_name']) > 150) {
                $error = 'Subject name is required (max 150 characters).';
            } elseif (!$courseRow || $semester < 1 || $semester > (int)$courseRow['total_semesters']) {
                $error = 'Select an active course and valid semester.';
            } elseif (!is_numeric($form['credits']) || (float)$form['credits'] <= 0 || (float)$form['credits'] > 20) {
                $error = 'Credits must be between 0.5 and 20.';
            } elseif ($maxMarks < 1 || $passMarks < 0 || $passMarks > $maxMarks) {
                $error = 'Pass marks must be between 0 and max marks.';
            } else {
                try {
                    $this->db->table('tbl_subjects')->insert([
                        'subject_code' => $form['subject_code'],
                        'subject_name' => $form['subject_name'],
                        'course_id' => $courseId,
                        'semester' => $semester,
                        'credits' => number_format((float)$form['credits'], 1, '.', ''),
                        'subject_type' => in_array($form['subject_type'], ['Theory', 'Practical', 'Elective'], true) ? $form['subject_type'] : 'Theory',
                        'faculty_id' => $facultyId ?: null,
                        'max_marks' => $maxMarks,
                        'pass_marks' => $passMarks,
                        'status' => in_array($form['status'], ['Active', 'Inactive'], true) ? $form['status'] : 'Active',
                    ]);
                    if ($facultyId) {
                        $this->db->table('tbl_faculty_courses')->ignore(true)->insert(['faculty_id' => $facultyId, 'course_id' => $courseId]);
                    }
                    $this->setFlash('success', "Subject '{$form['subject_code']}' added.");
                    return redirect()->to(site_url('subjects'));
                } catch (\Throwable $e) {
                    $error = 'Duplicate subject code or invalid data.';
                }
            }
        }

        return view('subjects/form', [
            'pageTitle' => 'Add Subject',
            'pageSubtitle' => 'Define a curriculum paper, credits, marks threshold, and assigned faculty.',
            'isEdit' => false,
            'form' => $form,
            'courses' => $courses,
            'facultyList' => $facultyList,
            'error' => $error,
        ]);
    }

    public function edit(int $id)
    {
        $subject = $this->db->table('tbl_subjects')->where('id', $id)->get()->getRowArray();
        if (!$subject) {
            $this->setFlash('error', 'Subject not found.');
            return redirect()->to(site_url('subjects'));
        }

        $courses = $this->db->table('tbl_course')->groupStart()->where('status', 'Active')->orWhere('id', (int)$subject['course_id'])->groupEnd()->orderBy('coursename', 'ASC')->get()->getResultArray();
        $facultyList = $this->db->table('tbl_faculty')->groupStart()->where('status', 'Active')->orWhere('id', (int)($subject['faculty_id'] ?? 0))->groupEnd()->orderBy('fullname', 'ASC')->get()->getResultArray();
        $error = '';

        if ($this->request->getMethod() === 'POST') {
            foreach (['subject_code', 'subject_name', 'course_id', 'semester', 'credits', 'subject_type', 'faculty_id', 'max_marks', 'pass_marks', 'status'] as $k) {
                $subject[$k] = trim((string)$this->request->getPost($k));
            }
            $subject['subject_code'] = strtoupper($subject['subject_code']);
            $courseId = (int)$subject['course_id'];
            $semester = (int)$subject['semester'];
            $facultyId = $subject['faculty_id'] !== '' ? (int)$subject['faculty_id'] : null;
            $maxMarks = (int)$subject['max_marks'];
            $passMarks = (int)$subject['pass_marks'];
            $courseRow = $this->db->table('tbl_course')->where('id', $courseId)->get()->getRowArray();

            if ($subject['subject_code'] === '' || $subject['subject_name'] === '' || !$courseRow || $semester < 1 || $semester > (int)$courseRow['total_semesters']) {
                $error = 'Please enter valid subject details and semester within course bounds.';
            } elseif ($maxMarks < 1 || $passMarks < 0 || $passMarks > $maxMarks) {
                $error = 'Pass marks must be between 0 and max marks.';
            } else {
                try {
                    $this->db->table('tbl_subjects')->where('id', $id)->update([
                        'subject_code' => $subject['subject_code'],
                        'subject_name' => $subject['subject_name'],
                        'course_id' => $courseId,
                        'semester' => $semester,
                        'credits' => number_format((float)$subject['credits'], 1, '.', ''),
                        'subject_type' => in_array($subject['subject_type'], ['Theory', 'Practical', 'Elective'], true) ? $subject['subject_type'] : 'Theory',
                        'faculty_id' => $facultyId ?: null,
                        'max_marks' => $maxMarks,
                        'pass_marks' => $passMarks,
                        'status' => in_array($subject['status'], ['Active', 'Inactive'], true) ? $subject['status'] : 'Active',
                    ]);
                    if ($facultyId) {
                        $this->db->table('tbl_faculty_courses')->ignore(true)->insert(['faculty_id' => $facultyId, 'course_id' => $courseId]);
                    }
                    $this->setFlash('success', "Subject '{$subject['subject_code']}' updated.");
                    return redirect()->to(site_url('subjects'));
                } catch (\Throwable $e) {
                    $error = 'Unable to update subject (possible duplicate code).';
                }
            }
        }

        return view('subjects/form', [
            'pageTitle' => 'Edit Subject',
            'pageSubtitle' => 'Update curriculum details and assigned faculty.',
            'isEdit' => true,
            'form' => $subject,
            'courses' => $courses,
            'facultyList' => $facultyList,
            'error' => $error,
        ]);
    }

    public function delete()
    {
        $id = (int)$this->request->getPost('id');
        if ($id > 0) {
            try {
                $this->db->table('tbl_subjects')->where('id', $id)->delete();
                $this->setFlash('success', 'Subject deleted successfully.');
            } catch (\Throwable $e) {
                $this->setFlash('error', 'Unable to delete subject because it is referenced in timetable, attendance, or exam records.');
            }
        }
        return redirect()->to(site_url('subjects'));
    }
}
