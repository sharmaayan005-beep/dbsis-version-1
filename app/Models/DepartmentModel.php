<?php

namespace App\Models;

use CodeIgniter\Model;

class DepartmentModel extends Model
{
    protected $table         = 'tbl_department';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['department_code', 'departmentname', 'description', 'location', 'hod_faculty_id', 'status'];

    protected $validationRules = [
        'department_code' => 'required|max_length[30]',
        'departmentname'  => 'required|max_length[150]',
        'status'          => 'in_list[Active,Inactive]',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listWithCounts(string $search = '', string $status = ''): array
    {
        $builder = $this->db->table('tbl_department d')
            ->select('d.*, f.fullname AS hod_name, COALESCE(cc.cnt, 0) AS course_count, COALESCE(fc.cnt, 0) AS faculty_count, COALESCE(sc.cnt, 0) AS student_count')
            ->join('tbl_faculty f', 'd.hod_faculty_id = f.id', 'left')
            ->join('(SELECT departmentid, COUNT(*) AS cnt FROM tbl_course GROUP BY departmentid) cc', 'cc.departmentid = d.id', 'left')
            ->join('(SELECT departmentid, COUNT(*) AS cnt FROM tbl_faculty GROUP BY departmentid) fc', 'fc.departmentid = d.id', 'left')
            ->join('(SELECT department_id, COUNT(*) AS cnt FROM tbl_students GROUP BY department_id) sc', 'sc.department_id = d.id', 'left');

        if ($search !== '') {
            $builder->groupStart()->like('d.departmentname', $search)->orLike('d.department_code', $search)->orLike('d.location', $search)->groupEnd();
        }
        if (in_array($status, ['Active', 'Inactive'], true)) {
            $builder->where('d.status', $status);
        }

        return $builder->orderBy('d.id', 'DESC')->get()->getResultArray();
    }
}
