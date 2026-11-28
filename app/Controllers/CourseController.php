<?php

namespace App\Controllers;

use App\Libraries\FeeService;

class CourseController extends BaseController
{
    public function index()
    {
        $search = trim((string)$this->request->getGet('search'));
        $deptFilter = trim((string)$this->request->getGet('department_id'));
        $statusFilter = trim((string)$this->request->getGet('status'));

        $builder = $this->db->table('tbl_course c')
            ->select("c.*, d.departmentname, (SELECT COUNT(*) FROM tbl_students st WHERE st.course_id = c.id) AS student_count")
            ->join('tbl_department d', 'c.departmentid = d.id', 'left');

        if ($search !== '') {
            $builder->groupStart()->like('c.coursename', $search)->orLike('c.course_code', $search)->groupEnd();
        }
        if ($deptFilter !== '' && ctype_digit($deptFilter)) {
            $builder->where('c.departmentid', (int)$deptFilter);
        }
        if (in_array($statusFilter, ['Active', 'Inactive'], true)) {
            $builder->where('c.status', $statusFilter);
        }

        $courses = $builder->orderBy('c.id', 'DESC')->get()->getResultArray();
        $departments = $this->db->table('tbl_department')->orderBy('departmentname', 'ASC')->get()->getResultArray();
        $pageActions = has_permission('course.create')
            ? '<a href="' . site_url('course/add') . '" class="erp-btn">' . erpIcon('plus', 15) . '<span>Add Course</span></a>'
            : '';

        return view('course/list', [
            'pageTitle' => 'Courses',
            'pageSubtitle' => 'Manage academic degree programs, semester structures, and program fees.',
            'pageActions' => $pageActions,
            'courses' => $courses,
            'departments' => $departments,
            'search' => $search,
            'deptFilter' => $deptFilter,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function add()
    {
        $departments = $this->db->table('tbl_department')->where('status', 'Active')->orderBy('departmentname', 'ASC')->get()->getResultArray();
        $error = '';
        $form = ['course_code' => '', 'coursename' => '', 'description' => '', 'duration' => '', 'total_semesters' => '6', 'fee' => '0.00', 'departmentid' => '', 'status' => 'Active'];

        if ($this->request->getMethod() === 'POST') {
            foreach (array_keys($form) as $k) {
                $form[$k] = trim((string)$this->request->getPost($k));
            }
            if ($form['status'] === '') $form['status'] = 'Active';
            $sems = (int)$form['total_semesters'] ?: 6;
            $fee = (float)$form['fee'];
            $deptId = (int)$form['departmentid'];

            if ($form['coursename'] === '' || $deptId < 1 || $sems < 1 || $sems > 12 || $fee < 0) {
                $error = 'Course name, valid department, semesters (1–12), and non-negative fee are required.';
            } else {
                $code = $form['course_code'] !== '' ? $form['course_code'] : sprintf('CRS-%03d', ((int)$this->db->query("SELECT COALESCE(MAX(id),0) AS m FROM tbl_course")->getRow()->m) + 1);
                try {
                    $this->db->table('tbl_course')->insert([
                        'course_code' => $code,
                        'coursename' => $form['coursename'],
                        'description' => $form['description'] !== '' ? $form['description'] : null,
                        'duration' => $form['duration'] !== '' ? $form['duration'] : null,
                        'total_semesters' => $sems,
                        'fee' => number_format($fee, 2, '.', ''),
                        'status' => in_array($form['status'], ['Active', 'Inactive'], true) ? $form['status'] : 'Active',
                        'departmentid' => $deptId,
                    ]);
                    $this->setFlash('success', "Course '{$form['coursename']}' registered successfully.");
                    return redirect()->to(site_url('course'));
                } catch (\Throwable $e) {
                    $error = 'Course code already exists or invalid department.';
                }
            }
        }

        return view('course/form', [
            'pageTitle' => 'Add Course',
            'pageSubtitle' => 'Register a new academic program.',
            'isEdit' => false,
            'form' => $form,
            'departments' => $departments,
            'error' => $error,
        ]);
    }

    public function edit(int $id)
    {
        $course = $this->db->table('tbl_course')->where('id', $id)->get()->getRowArray();
        if (!$course) {
            $this->setFlash('error', 'Course not found.');
            return redirect()->to(site_url('course'));
        }
        $departments = $this->db->table('tbl_department')->orderBy('departmentname', 'ASC')->get()->getResultArray();
        $error = '';

        if ($this->request->getMethod() === 'POST') {
            $code = trim((string)$this->request->getPost('course_code'));
            $name = trim((string)$this->request->getPost('coursename'));
            $desc = trim((string)$this->request->getPost('description'));
            $dur = trim((string)$this->request->getPost('duration'));
            $sems = (int)$this->request->getPost('total_semesters') ?: 6;
            $fee = (float)$this->request->getPost('fee');
            $deptId = (int)$this->request->getPost('departmentid');
            $status = trim((string)($this->request->getPost('status') ?? 'Active'));

            if ($name === '' || $deptId < 1 || $sems < 1 || $sems > 12 || $fee < 0) {
                $error = 'Valid course name, department, semesters (1–12), and non-negative fee required.';
            } else {
                $this->db->table('tbl_course')->where('id', $id)->update([
                    'course_code' => $code !== '' ? $code : $course['course_code'],
                    'coursename' => $name,
                    'description' => $desc !== '' ? $desc : null,
                    'duration' => $dur !== '' ? $dur : null,
                    'total_semesters' => $sems,
                    'fee' => number_format($fee, 2, '.', ''),
                    'status' => in_array($status, ['Active', 'Inactive'], true) ? $status : 'Active',
                    'departmentid' => $deptId,
                ]);
                $this->setFlash('success', "Course '{$name}' updated.");
                return redirect()->to(site_url('course/view/' . $id));
            }
        }

        return view('course/form', [
            'pageTitle' => 'Edit Course',
            'pageSubtitle' => 'Update course metadata, semesters, and program fee.',
            'isEdit' => true,
            'form' => $course,
            'departments' => $departments,
            'error' => $error,
        ]);
    }

    public function view(int $id)
    {
        $course = $this->db->table('tbl_course c')
            ->select('c.*, d.departmentname')
            ->join('tbl_department d', 'c.departmentid = d.id')
            ->where('c.id', $id)
            ->get()
            ->getRowArray();

        if (!$course) {
            $this->setFlash('error', 'Course not found.');
            return redirect()->to(site_url('course'));
        }

        $subjects = $this->db->table('tbl_subjects s')
            ->select('s.*, f.fullname AS faculty_name')
            ->join('tbl_faculty f', 's.faculty_id = f.id', 'left')
            ->where('s.course_id', $id)
            ->orderBy('s.semester', 'ASC')->orderBy('s.subject_code', 'ASC')
            ->get()->getResultArray();

        $students = $this->db->table('tbl_students')->where('course_id', $id)->orderBy('current_semester', 'ASC')->orderBy('fullname', 'ASC')->limit(25)->get()->getResultArray();
        $feeStructures = $this->db->table('tbl_fee_structures')->where('course_id', $id)->where('status', 'Active')->orderBy('semester', 'ASC')->get()->getResultArray();
        $splitSuggestion = FeeService::splitCourseFeeAcrossSemesters((float)$course['fee'], (int)$course['total_semesters']);

        return view('course/view', [
            'pageTitle' => $course['coursename'],
            'pageSubtitle' => 'Course overview, semester fee schedule, subjects, and enrolled students.',
            'course' => $course,
            'subjects' => $subjects,
            'students' => $students,
            'feeStructures' => $feeStructures,
            'splitSuggestion' => $splitSuggestion,
        ]);
    }

    public function delete()
    {
        $id = (int)$this->request->getPost('id');
        if ($id < 1) {
            $this->setFlash('error', 'Invalid course ID.');
            return redirect()->to(site_url('course'));
        }
        $inUse = $this->db->table('tbl_students')->where('course_id', $id)->countAllResults()
            + $this->db->table('tbl_subjects')->where('course_id', $id)->countAllResults()
            + $this->db->table('tbl_fee_structures')->where('course_id', $id)->countAllResults();

        if ($inUse > 0) {
            $this->setFlash('error', 'Cannot delete course with linked students, subjects, or fee structures.');
        } else {
            $this->db->table('tbl_course')->where('id', $id)->delete();
            $this->setFlash('success', 'Course deleted.');
        }
        return redirect()->to(site_url('course'));
    }
}
