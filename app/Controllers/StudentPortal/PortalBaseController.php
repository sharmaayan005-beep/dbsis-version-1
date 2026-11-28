<?php

namespace App\Controllers\StudentPortal;

use App\Controllers\BaseController;

class PortalBaseController extends BaseController
{
    protected function student(): array
    {
        $sid = (int)$this->session->get('student_id');
        return $this->db->table('tbl_students s')
            ->select('s.*, c.coursename, c.total_semesters, d.departmentname')
            ->join('tbl_course c', 's.course_id = c.id')
            ->join('tbl_department d', 's.department_id = d.id')
            ->where('s.id', $sid)
            ->get()
            ->getRowArray() ?? [];
    }
}
