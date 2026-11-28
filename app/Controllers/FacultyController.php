<?php

namespace App\Controllers;

class FacultyController extends BaseController
{
    public function index()
    {
        $search = trim((string)$this->request->getGet('search'));
        $deptFilter = trim((string)$this->request->getGet('departmentid'));

        $builder = $this->db->table('tbl_faculty f')
            ->select('f.*, d.departmentname, d.hod_faculty_id')
            ->join('tbl_department d', 'f.departmentid = d.id', 'left');

        if ($search !== '') {
            $builder->groupStart()->like('f.fullname', $search)->orLike('f.employee_code', $search)->orLike('f.email', $search)->groupEnd();
        }
        if ($deptFilter !== '' && ctype_digit($deptFilter)) {
            $builder->where('f.departmentid', (int)$deptFilter);
        }

        $faculty = $builder->orderBy('f.id', 'DESC')->get()->getResultArray();
        $departments = $this->db->table('tbl_department')->orderBy('departmentname', 'ASC')->get()->getResultArray();
        $pageActions = has_permission('faculty.create')
            ? '<a href="' . site_url('faculty/registration') . '" class="erp-btn">' . erpIcon('user-plus', 15) . '<span>Register Faculty</span></a>'
            : '';

        return view('faculty/list', [
            'pageTitle' => 'Faculty Directory',
            'pageSubtitle' => 'Manage teaching staff, designations, department HODs, and subject allocations.',
            'pageActions' => $pageActions,
            'faculty' => $faculty,
            'departments' => $departments,
            'search' => $search,
            'deptFilter' => $deptFilter,
        ]);
    }

    public function register()
    {
        $departments = $this->db->table('tbl_department')->where('status', 'Active')->orderBy('departmentname', 'ASC')->get()->getResultArray();
        $courses = $this->db->table('tbl_course c')->select('c.id, c.coursename, d.departmentname')->join('tbl_department d', 'c.departmentid = d.id')->where('c.status', 'Active')->orderBy('c.coursename', 'ASC')->get()->getResultArray();
        $availableUsers = $this->db->query("SELECT u.id, u.name, u.email FROM tbl_users u LEFT JOIN tbl_faculty f ON f.user_id = u.id WHERE f.id IS NULL AND u.status = 1 ORDER BY u.name ASC")->getResultArray();

        $error = '';
        $form = ['employee_code' => '', 'fullname' => '', 'email' => '', 'phone' => '', 'qualification' => '', 'designation' => 'Assistant Professor', 'joining_date' => date('Y-m-d'), 'departmentid' => (string)$this->request->getGet('department_id'), 'status' => 'Active', 'user_id' => ''];

        if ($this->request->getMethod() === 'POST') {
            foreach (array_keys($form) as $k) {
                $form[$k] = trim((string)$this->request->getPost($k));
            }
            $deptId = (int)$form['departmentid'];
            $userId = ctype_digit($form['user_id']) ? (int)$form['user_id'] : null;
            $selectedCourses = array_map('intval', (array)($this->request->getPost('courses') ?? []));

            if ($form['fullname'] === '' || !filter_var($form['email'], FILTER_VALIDATE_EMAIL) || $deptId < 1) {
                $error = 'Please enter valid faculty details.';
            } elseif ($form['designation'] === '') {
                $error = 'Designation is required.';
            } else {
                $code = $form['employee_code'] !== '' ? $form['employee_code'] : sprintf('FAC-%04d', ((int)$this->db->query("SELECT COALESCE(MAX(id),0) AS m FROM tbl_faculty")->getRow()->m) + 1);
                try {
                    $this->db->transStart();
                    $this->db->table('tbl_faculty')->insert([
                        'employee_code' => $code,
                        'fullname' => $form['fullname'],
                        'email' => $form['email'],
                        'phone' => $form['phone'] !== '' ? $form['phone'] : null,
                        'qualification' => $form['qualification'] !== '' ? $form['qualification'] : null,
                        'designation' => $form['designation'],
                        'joining_date' => $form['joining_date'] !== '' ? $form['joining_date'] : null,
                        'departmentid' => $deptId,
                        'status' => in_array($form['status'], ['Active', 'Inactive'], true) ? $form['status'] : 'Active',
                        'user_id' => $userId,
                    ]);
                    $fid = (int)$this->db->insertID();
                    foreach (array_unique($selectedCourses) as $cid) {
                        if ($cid > 0) {
                            $this->db->table('tbl_faculty_courses')->ignore(true)->insert(['faculty_id' => $fid, 'course_id' => $cid]);
                        }
                    }
                    $this->db->transComplete();
                    $this->setFlash('success', "Faculty '{$form['fullname']}' ($code) registered successfully.");
                    return redirect()->to(site_url('faculty/view/' . $fid));
                } catch (\Throwable $e) {
                    $error = 'Unable to register faculty. Employee code or email may already exist.';
                }
            }
        }

        return view('faculty/form', [
            'pageTitle' => 'Register Faculty',
            'pageSubtitle' => 'Onboard faculty with employee code, designation, and course assignments.',
            'isEdit' => false,
            'form' => $form,
            'departments' => $departments,
            'courses' => $courses,
            'availableUsers' => $availableUsers,
            'selectedCourses' => [],
            'subjectsList' => [],
            'isCurrentHod' => false,
            'error' => $error,
        ]);
    }

    public function edit(int $id)
    {
        $fac = $this->db->table('tbl_faculty')->where('id', $id)->get()->getRowArray();
        if (!$fac) {
            $this->setFlash('error', 'Faculty record not found.');
            return redirect()->to(site_url('faculty'));
        }
        $origDeptId = (int)$fac['departmentid'];
        $isCurrentHod = (int)$this->db->table('tbl_department')->where(['id' => $origDeptId, 'hod_faculty_id' => $id])->countAllResults() > 0;

        $departments = $this->db->table('tbl_department')->orderBy('departmentname', 'ASC')->get()->getResultArray();
        $courses = $this->db->table('tbl_course c')->select('c.id, c.coursename, d.departmentname')->join('tbl_department d', 'c.departmentid = d.id')->orderBy('c.coursename', 'ASC')->get()->getResultArray();
        $availableUsers = $this->db->query("SELECT u.id, u.name, u.email FROM tbl_users u LEFT JOIN tbl_faculty f ON f.user_id = u.id WHERE (f.id IS NULL OR f.id = ?) AND u.status = 1 ORDER BY u.name ASC", [$id])->getResultArray();
        $selectedCourses = array_map('intval', array_column($this->db->table('tbl_faculty_courses')->select('course_id')->where('faculty_id', $id)->get()->getResultArray(), 'course_id'));
        $subjectsList = $this->db->table('tbl_subjects s')->select('s.*, c.coursename')->join('tbl_course c', 's.course_id = c.id')->where('s.status', 'Active')->orderBy('c.coursename', 'ASC')->orderBy('s.semester', 'ASC')->orderBy('s.subject_code', 'ASC')->get()->getResultArray();
        $error = '';

        if ($this->request->getMethod() === 'POST') {
            $fullname = trim((string)$this->request->getPost('fullname'));
            $email = trim((string)$this->request->getPost('email'));
            $code = trim((string)$this->request->getPost('employee_code'));
            $phone = trim((string)$this->request->getPost('phone'));
            $qual = trim((string)$this->request->getPost('qualification'));
            $desig = trim((string)$this->request->getPost('designation'));
            $joinDate = trim((string)$this->request->getPost('joining_date'));
            $deptId = (int)$this->request->getPost('departmentid');
            $status = trim((string)($this->request->getPost('status') ?? 'Active'));
            $userId = ctype_digit((string)$this->request->getPost('user_id')) ? (int)$this->request->getPost('user_id') : null;
            $makeHod = $this->request->getPost('is_hod') === '1';
            $postCourses = array_unique(array_filter(array_map('intval', (array)($this->request->getPost('courses') ?? []))));
            $postSubjects = array_unique(array_filter(array_map('intval', (array)($this->request->getPost('subjects') ?? []))));

            if ($fullname === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $deptId < 1 || $desig === '') {
                $error = 'Valid name, email, designation, and department are required.';
            } elseif ($makeHod && $status !== 'Active') {
                $error = 'Cannot appoint an Inactive faculty member as HOD.';
            } else {
                $this->db->transStart();
                $this->db->table('tbl_faculty')->where('id', $id)->update([
                    'employee_code' => $code !== '' ? $code : $fac['employee_code'],
                    'fullname' => $fullname,
                    'email' => $email,
                    'phone' => $phone !== '' ? $phone : null,
                    'qualification' => $qual !== '' ? $qual : null,
                    'designation' => $desig,
                    'joining_date' => $joinDate !== '' ? $joinDate : null,
                    'departmentid' => $deptId,
                    'status' => in_array($status, ['Active', 'Inactive'], true) ? $status : 'Active',
                    'user_id' => $userId,
                ]);

                // Sync HOD appointments cleanly
                if ($origDeptId !== $deptId || !$makeHod || $status !== 'Active') {
                    $this->db->table('tbl_department')->where(['id' => $origDeptId, 'hod_faculty_id' => $id])->update(['hod_faculty_id' => null]);
                }
                if ($makeHod && $status === 'Active') {
                    $this->db->table('tbl_department')->where('id', $deptId)->update(['hod_faculty_id' => $id]);
                }

                // Sync subject assignments & auto-link their courses
                $this->db->table('tbl_subjects')->where('faculty_id', $id)->update(['faculty_id' => null]);
                if ($postSubjects) {
                    $this->db->table('tbl_subjects')->whereIn('id', $postSubjects)->update(['faculty_id' => $id]);
                    $subCourseRows = $this->db->table('tbl_subjects')->select('course_id')->whereIn('id', $postSubjects)->get()->getResultArray();
                    foreach ($subCourseRows as $scr) {
                        $postCourses[] = (int)$scr['course_id'];
                    }
                    $postCourses = array_unique($postCourses);
                }

                $this->db->table('tbl_faculty_courses')->where('faculty_id', $id)->delete();
                foreach ($postCourses as $cid) {
                    $this->db->table('tbl_faculty_courses')->ignore(true)->insert(['faculty_id' => $id, 'course_id' => $cid]);
                }
                $this->db->transComplete();

                $this->setFlash('success', "Faculty '{$fullname}' updated.");
                return redirect()->to(site_url('faculty/view/' . $id));
            }
        }

        return view('faculty/form', [
            'pageTitle' => 'Edit Faculty',
            'pageSubtitle' => 'Update staff details, department transfer, HOD appointment, and subject allocations.',
            'isEdit' => true,
            'form' => $fac,
            'departments' => $departments,
            'courses' => $courses,
            'availableUsers' => $availableUsers,
            'selectedCourses' => $selectedCourses,
            'subjectsList' => $subjectsList,
            'isCurrentHod' => $isCurrentHod,
            'error' => $error,
        ]);
    }

    public function view(int $id)
    {
        $fac = $this->db->table('tbl_faculty f')
            ->select('f.*, d.departmentname, d.hod_faculty_id, u.email AS user_email')
            ->join('tbl_department d', 'f.departmentid = d.id')
            ->join('tbl_users u', 'f.user_id = u.id', 'left')
            ->where('f.id', $id)
            ->get()->getRowArray();

        if (!$fac) {
            $this->setFlash('error', 'Faculty member not found.');
            return redirect()->to(site_url('faculty'));
        }

        $courses = $this->db->table('tbl_faculty_courses fc')->select('c.*')->join('tbl_course c', 'fc.course_id = c.id')->where('fc.faculty_id', $id)->get()->getResultArray();
        $subjects = $this->db->table('tbl_subjects s')->select('s.*, c.coursename')->join('tbl_course c', 's.course_id = c.id')->where('s.faculty_id', $id)->orderBy('c.coursename', 'ASC')->orderBy('s.semester', 'ASC')->get()->getResultArray();
        $loans = $this->db->table('tbl_library_issues li')->select('li.*, b.title, b.isbn')->join('tbl_library_books b', 'li.book_id = b.id')->where(['li.borrower_type' => 'Faculty', 'li.faculty_id' => $id])->orderBy('li.id', 'DESC')->limit(10)->get()->getResultArray();

        return view('faculty/view', [
            'pageTitle' => $fac['fullname'],
            'pageSubtitle' => ($fac['employee_code'] ?? '') . ' · ' . $fac['designation'],
            'fac' => $fac,
            'courses' => $courses,
            'subjects' => $subjects,
            'loans' => $loans,
        ]);
    }

    public function delete()
    {
        $id = (int)$this->request->getPost('id');
        if ($id > 0) {
            $this->db->transStart();
            $this->db->table('tbl_department')->where('hod_faculty_id', $id)->update(['hod_faculty_id' => null]);
            $this->db->table('tbl_subjects')->where('faculty_id', $id)->update(['faculty_id' => null]);
            $this->db->table('tbl_faculty')->where('id', $id)->delete();
            $this->db->transComplete();
            $this->setFlash('success', 'Faculty deleted.');
        }
        return redirect()->to(site_url('faculty'));
    }
}
