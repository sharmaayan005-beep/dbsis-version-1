<?php

namespace App\Controllers;

class DepartmentController extends BaseController
{
    public function index()
    {
        $search = trim((string)$this->request->getGet('search'));
        $statusFilter = trim((string)$this->request->getGet('status'));

        $builder = $this->db->table('tbl_department d')
            ->select("d.*, f.fullname AS hod_name, (SELECT COUNT(*) FROM tbl_course c WHERE c.departmentid = d.id) AS course_count, (SELECT COUNT(*) FROM tbl_faculty fac WHERE fac.departmentid = d.id) AS faculty_count, (SELECT COUNT(*) FROM tbl_students st WHERE st.department_id = d.id) AS student_count")
            ->join('tbl_faculty f', 'd.hod_faculty_id = f.id', 'left');

        if ($search !== '') {
            $builder->groupStart()->like('d.departmentname', $search)->orLike('d.department_code', $search)->orLike('d.location', $search)->groupEnd();
        }
        if (in_array($statusFilter, ['Active', 'Inactive'], true)) {
            $builder->where('d.status', $statusFilter);
        }

        $departments = $builder->orderBy('d.id', 'DESC')->get()->getResultArray();
        $pageActions = has_permission('department.create')
            ? '<a href="' . site_url('department/add') . '" class="erp-btn">' . erpIcon('plus', 15) . '<span>Add Department</span></a>'
            : '';

        return view('department/list', [
            'pageTitle' => 'Departments',
            'pageSubtitle' => 'Manage academic departments, codes, Heads of Department, and capacity.',
            'pageActions' => $pageActions,
            'departments' => $departments,
            'search' => $search,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function add()
    {
        $error = '';
        $form = ['department_code' => '', 'departmentname' => '', 'description' => '', 'location' => '', 'status' => 'Active'];

        if ($this->request->getMethod() === 'POST') {
            foreach (array_keys($form) as $k) {
                $form[$k] = trim((string)$this->request->getPost($k));
            }
            if ($form['status'] === '') $form['status'] = 'Active';

            if ($form['departmentname'] === '' || mb_strlen($form['departmentname']) > 150) {
                $error = 'Department name is required (max 150 chars).';
            } elseif (!in_array($form['status'], ['Active', 'Inactive'], true)) {
                $error = 'Invalid status.';
            } else {
                $code = $form['department_code'];
                if ($code === '') {
                    $next = ((int)$this->db->query("SELECT COALESCE(MAX(id),0) AS m FROM tbl_department")->getRow()->m) + 1;
                    $code = sprintf('DEPT-%03d', $next);
                }
                try {
                    $this->db->table('tbl_department')->insert([
                        'department_code' => $code,
                        'departmentname' => $form['departmentname'],
                        'description' => $form['description'] !== '' ? $form['description'] : null,
                        'location' => $form['location'] !== '' ? $form['location'] : null,
                        'status' => $form['status'],
                    ]);
                    $this->setFlash('success', "Department '{$form['departmentname']}' added successfully.");
                    return redirect()->to(site_url('department'));
                } catch (\Throwable $e) {
                    $error = 'Department code or name already exists.';
                }
            }
        }

        return view('department/form', [
            'pageTitle' => 'Add Department',
            'pageSubtitle' => 'Register a new academic department.',
            'isEdit' => false,
            'form' => $form,
            'facultyList' => [],
            'error' => $error,
        ]);
    }

    public function edit(int $id)
    {
        $dept = $this->db->table('tbl_department')->where('id', $id)->get()->getRowArray();
        if (!$dept) {
            $this->setFlash('error', 'Department not found.');
            return redirect()->to(site_url('department'));
        }
        $facultyList = $this->db->table('tbl_faculty')->where('departmentid', $id)->where('status', 'Active')->orderBy('fullname', 'ASC')->get()->getResultArray();
        $error = '';

        if ($this->request->getMethod() === 'POST') {
            $code = trim((string)$this->request->getPost('department_code'));
            $name = trim((string)$this->request->getPost('departmentname'));
            $desc = trim((string)$this->request->getPost('description'));
            $loc = trim((string)$this->request->getPost('location'));
            $status = trim((string)($this->request->getPost('status') ?? 'Active'));
            $hodId = (int)$this->request->getPost('hod_faculty_id') ?: null;

            if ($name === '' || !in_array($status, ['Active', 'Inactive'], true)) {
                $error = 'Valid department name and status required.';
            } else {
                if ($hodId !== null) {
                    $okFac = $this->db->table('tbl_faculty')->where(['id' => $hodId, 'departmentid' => $id, 'status' => 'Active'])->countAllResults();
                    if ($okFac < 1) {
                        $error = 'HOD must be an Active faculty member in this department.';
                    }
                }
                if ($error === '') {
                    $this->db->table('tbl_department')->where('id', $id)->update([
                        'department_code' => $code !== '' ? $code : $dept['department_code'],
                        'departmentname' => $name,
                        'description' => $desc !== '' ? $desc : null,
                        'location' => $loc !== '' ? $loc : null,
                        'hod_faculty_id' => $hodId,
                        'status' => $status,
                    ]);
                    $this->setFlash('success', "Department '{$name}' updated.");
                    return redirect()->to(site_url('department/view/' . $id));
                }
            }
            $dept = array_merge($dept, ['department_code' => $code, 'departmentname' => $name, 'description' => $desc, 'location' => $loc, 'status' => $status, 'hod_faculty_id' => $hodId]);
        }

        return view('department/form', [
            'pageTitle' => 'Edit Department',
            'pageSubtitle' => 'Update department metadata and HOD.',
            'isEdit' => true,
            'form' => $dept,
            'facultyList' => $facultyList,
            'error' => $error,
        ]);
    }

    public function view(int $id)
    {
        $dept = $this->db->table('tbl_department d')
            ->select('d.*, f.fullname AS hod_name, f.employee_code AS hod_code')
            ->join('tbl_faculty f', 'd.hod_faculty_id = f.id', 'left')
            ->where('d.id', $id)
            ->get()
            ->getRowArray();

        if (!$dept) {
            $this->setFlash('error', 'Department not found.');
            return redirect()->to(site_url('department'));
        }

        if ($this->request->getMethod() === 'POST' && $this->request->getPost('action') === 'assign_hod') {
            if (!has_permission('department.edit')) {
                return $this->denyAccess('department.edit');
            }
            $hodId = (int)$this->request->getPost('hod_faculty_id') ?: null;
            if ($hodId !== null) {
                $ok = $this->db->table('tbl_faculty')->where(['id' => $hodId, 'departmentid' => $id, 'status' => 'Active'])->countAllResults();
                if ($ok < 1) {
                    $this->setFlash('error', 'Selected faculty must be Active and belong to this department.');
                    return redirect()->to(site_url('department/view/' . $id));
                }
            }
            $this->db->table('tbl_department')->where('id', $id)->update(['hod_faculty_id' => $hodId]);
            $this->setFlash('success', $hodId ? 'Head of Department appointed.' : 'Head of Department cleared.');
            return redirect()->to(site_url('department/view/' . $id));
        }

        $courses = $this->db->table('tbl_course')->where('departmentid', $id)->orderBy('coursename', 'ASC')->get()->getResultArray();
        $faculty = $this->db->table('tbl_faculty')->where('departmentid', $id)->orderBy('fullname', 'ASC')->get()->getResultArray();
        $students = $this->db->table('tbl_students s')->select('s.*, c.coursename')->join('tbl_course c', 's.course_id = c.id')->where('s.department_id', $id)->orderBy('s.id', 'DESC')->limit(20)->get()->getResultArray();

        return view('department/view', [
            'pageTitle' => $dept['departmentname'],
            'pageSubtitle' => 'Department Hub · Courses, Faculty, HOD, and Students.',
            'dept' => $dept,
            'courses' => $courses,
            'faculty' => $faculty,
            'students' => $students,
        ]);
    }

    public function delete()
    {
        $id = (int)$this->request->getPost('id');
        if ($id < 1) {
            $this->setFlash('error', 'Invalid department ID.');
            return redirect()->to(site_url('department'));
        }
        $hasCourses = $this->db->table('tbl_course')->where('departmentid', $id)->countAllResults();
        $hasFac = $this->db->table('tbl_faculty')->where('departmentid', $id)->countAllResults();
        $hasStu = $this->db->table('tbl_students')->where('department_id', $id)->countAllResults();
        if ($hasCourses || $hasFac || $hasStu) {
            $this->setFlash('error', 'Cannot delete department while courses, faculty, or students are assigned.');
        } else {
            $this->db->table('tbl_department')->where('id', $id)->delete();
            $this->setFlash('success', 'Department deleted.');
        }
        return redirect()->to(site_url('department'));
    }
}
