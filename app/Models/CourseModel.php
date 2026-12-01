<?php

namespace App\Models;

use CodeIgniter\Model;

class CourseModel extends Model
{
    protected $table         = 'tbl_course';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['course_code', 'coursename', 'description', 'duration', 'total_semesters', 'fee', 'status', 'departmentid'];

    protected $validationRules = [
        'course_code'     => 'required|max_length[30]',
        'coursename'      => 'required|max_length[150]',
        'total_semesters' => 'required|is_natural_no_zero|less_than_equal_to[12]',
        'departmentid'    => 'required|is_natural_no_zero',
        'status'          => 'in_list[Active,Inactive]',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listWithCounts(string $search = '', string $deptId = '', string $status = ''): array
    {
        $builder = $this->db->table('tbl_course c')
            ->select('c.*, d.departmentname, COALESCE(sc.cnt, 0) AS student_count')
            ->join('tbl_department d', 'c.departmentid = d.id', 'left')
            ->join('(SELECT course_id, COUNT(*) AS cnt FROM tbl_students GROUP BY course_id) sc', 'sc.course_id = c.id', 'left');

        if ($search !== '') {
            $builder->groupStart()->like('c.coursename', $search)->orLike('c.course_code', $search)->groupEnd();
        }
        if ($deptId !== '' && ctype_digit($deptId)) {
            $builder->where('c.departmentid', (int)$deptId);
        }
        if (in_array($status, ['Active', 'Inactive'], true)) {
            $builder->where('c.status', $status);
        }

        return $builder->orderBy('c.id', 'DESC')->get()->getResultArray();
    }
}
