<?php

namespace App\Controllers;

class TimetableController extends BaseController
{
    private array $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    public function index()
    {
        $canManage = has_permission('timetable.manage');
        $courses = $this->db->table('tbl_course')->orderBy('coursename', 'ASC')->get()->getResultArray();
        $facultyList = $this->db->table('tbl_faculty')->orderBy('fullname', 'ASC')->get()->getResultArray();

        $courseFilter = trim((string)$this->request->getGet('course_id'));
        $semesterFilter = trim((string)$this->request->getGet('semester'));
        $facultyFilter = trim((string)$this->request->getGet('faculty_id'));
        $dayFilter = trim((string)$this->request->getGet('day_of_week'));

        $builder = $this->db->table('tbl_timetable t')
            ->select('t.*, c.coursename, s.subject_code, s.subject_name, f.fullname AS faculty_name')
            ->join('tbl_course c', 't.course_id = c.id')
            ->join('tbl_subjects s', 't.subject_id = s.id')
            ->join('tbl_faculty f', 't.faculty_id = f.id', 'left');

        if ($courseFilter !== '' && ctype_digit($courseFilter)) $builder->where('t.course_id', (int)$courseFilter);
        if ($semesterFilter !== '' && ctype_digit($semesterFilter)) $builder->where('t.semester', (int)$semesterFilter);
        if ($facultyFilter !== '' && ctype_digit($facultyFilter)) $builder->where('t.faculty_id', (int)$facultyFilter);
        if (in_array($dayFilter, $this->days, true)) $builder->where('t.day_of_week', $dayFilter);

        $slots = $builder->orderBy("FIELD(t.day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday')", '', false)
            ->orderBy('t.start_time', 'ASC')->get()->getResultArray();

        $byDay = array_fill_keys($this->days, []);
        foreach ($slots as $slot) {
            $byDay[$slot['day_of_week']][] = $slot;
        }
        $displayDays = in_array($dayFilter, $this->days, true) ? [$dayFilter] : $this->days;
        $pageActions = $canManage ? '<a href="' . site_url('timetable/add') . '" class="erp-btn">' . erpIcon('plus', 15) . '<span>Add Class Slot</span></a>' : '';

        return view('timetable/index', [
            'pageTitle' => 'Timetable',
            'pageSubtitle' => 'Weekly class schedule by course, semester, faculty, and classroom.',
            'pageActions' => $pageActions,
            'courses' => $courses,
            'facultyList' => $facultyList,
            'days' => $this->days,
            'displayDays' => $displayDays,
            'byDay' => $byDay,
            'courseFilter' => $courseFilter,
            'semesterFilter' => $semesterFilter,
            'facultyFilter' => $facultyFilter,
            'dayFilter' => $dayFilter,
            'canManage' => $canManage,
        ]);
    }

    public function add()
    {
        return $this->saveSlot(null);
    }

    public function edit(int $id)
    {
        return $this->saveSlot($id);
    }

    private function saveSlot(?int $id)
    {
        $isEdit = $id !== null;
        $form = $isEdit
            ? $this->db->table('tbl_timetable')->where('id', $id)->get()->getRowArray()
            : ['course_id' => (string)$this->request->getGet('course_id'), 'semester' => (string)($this->request->getGet('semester') ?: '1'), 'subject_id' => '', 'faculty_id' => '', 'day_of_week' => 'Monday', 'start_time' => '09:00', 'end_time' => '10:00', 'room_no' => '', 'status' => 'Active'];

        if (!$form) {
            $this->setFlash('error', 'Timetable slot not found.');
            return redirect()->to(site_url('timetable'));
        }

        $courses = $this->db->table('tbl_course')->orderBy('coursename', 'ASC')->get()->getResultArray();
        $subjects = $this->db->table('tbl_subjects')->orderBy('subject_code', 'ASC')->get()->getResultArray();
        $facultyList = $this->db->table('tbl_faculty')->orderBy('fullname', 'ASC')->get()->getResultArray();
        $error = '';

        if ($this->request->getMethod() === 'POST') {
            foreach (['course_id', 'semester', 'subject_id', 'faculty_id', 'day_of_week', 'start_time', 'end_time', 'room_no', 'status'] as $k) {
                $form[$k] = trim((string)$this->request->getPost($k));
            }
            $courseId = (int)$form['course_id'];
            $semester = (int)$form['semester'];
            $subjectId = (int)$form['subject_id'];
            $facultyId = $form['faculty_id'] !== '' ? (int)$form['faculty_id'] : null;
            $subRow = $this->db->table('tbl_subjects')->where('id', $subjectId)->get()->getRowArray();

            if (!$courseId || !$semester || !$subRow) {
                $error = 'Please select a valid course, semester, and subject.';
            } elseif ((int)$subRow['course_id'] !== $courseId || (int)$subRow['semester'] !== $semester) {
                $error = 'Selected subject does not belong to the chosen course and semester.';
            } elseif (!in_array($form['day_of_week'], $this->days, true)) {
                $error = 'Please select a valid day of the week.';
            } elseif (strtotime($form['end_time']) <= strtotime($form['start_time'])) {
                $error = 'End time must be after start time.';
            } else {
                $startSql = strlen($form['start_time']) === 5 ? $form['start_time'] . ':00' : $form['start_time'];
                $endSql = strlen($form['end_time']) === 5 ? $form['end_time'] . ':00' : $form['end_time'];

                if ($form['status'] === 'Active') {
                    $excl = $isEdit ? " AND id != " . (int)$id : '';
                    if ($this->db->query("SELECT id FROM tbl_timetable WHERE status='Active' $excl AND course_id=? AND semester=? AND day_of_week=? AND start_time < ? AND end_time > ? LIMIT 1", [$courseId, $semester, $form['day_of_week'], $endSql, $startSql])->getRow()) {
                        $error = 'Schedule conflict: this course and semester already have a class during that time.';
                    } elseif ($facultyId && $this->db->query("SELECT id FROM tbl_timetable WHERE status='Active' $excl AND faculty_id=? AND day_of_week=? AND start_time < ? AND end_time > ? LIMIT 1", [$facultyId, $form['day_of_week'], $endSql, $startSql])->getRow()) {
                        $error = 'Faculty conflict: this faculty member is already scheduled at that time.';
                    } elseif ($form['room_no'] !== '' && $this->db->query("SELECT id FROM tbl_timetable WHERE status='Active' $excl AND room_no=? AND day_of_week=? AND start_time < ? AND end_time > ? LIMIT 1", [$form['room_no'], $form['day_of_week'], $endSql, $startSql])->getRow()) {
                        $error = "Room conflict: room '{$form['room_no']}' is already occupied during that time.";
                    }
                }

                if (!$error) {
                    $payload = [
                        'course_id' => $courseId,
                        'semester' => $semester,
                        'subject_id' => $subjectId,
                        'faculty_id' => $facultyId ?: null,
                        'day_of_week' => $form['day_of_week'],
                        'start_time' => $startSql,
                        'end_time' => $endSql,
                        'room_no' => $form['room_no'] !== '' ? $form['room_no'] : null,
                        'status' => in_array($form['status'], ['Active', 'Inactive'], true) ? $form['status'] : 'Active',
                    ];
                    if ($isEdit) {
                        $this->db->table('tbl_timetable')->where('id', $id)->update($payload);
                        $this->setFlash('success', 'Timetable slot updated.');
                    } else {
                        $this->db->table('tbl_timetable')->insert($payload);
                        $this->setFlash('success', 'Class slot scheduled successfully.');
                    }
                    return redirect()->to(site_url('timetable'));
                }
            }
        }

        return view('timetable/form', [
            'pageTitle' => $isEdit ? 'Edit Class Slot' : 'Add Class Slot',
            'pageSubtitle' => 'Schedule classes with automated course, faculty, and room conflict checks.',
            'isEdit' => $isEdit,
            'form' => $form,
            'courses' => $courses,
            'subjects' => $subjects,
            'facultyList' => $facultyList,
            'days' => $this->days,
            'error' => $error,
        ]);
    }

    public function delete()
    {
        $id = (int)$this->request->getPost('id');
        if ($id > 0) {
            $this->db->table('tbl_timetable')->where('id', $id)->delete();
            $this->setFlash('success', 'Timetable slot deleted.');
        }
        return redirect()->to(site_url('timetable'));
    }
}
