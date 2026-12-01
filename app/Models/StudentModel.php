<?php

namespace App\Models;

use CodeIgniter\Model;

class StudentModel extends Model
{
    protected $table         = 'tbl_students';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'admission_no', 'roll_no', 'fullname', 'email', 'phone', 'gender', 'dob',
        'address', 'guardian_name', 'guardian_phone', 'department_id', 'course_id',
        'current_semester', 'admission_date', 'status', 'portal_enabled',
        'portal_password', 'last_portal_login',
    ];

    protected $validationRules = [
        'admission_no'     => 'required|max_length[40]',
        'fullname'         => 'required|max_length[150]',
        'email'            => 'required|valid_email|max_length[150]',
        'department_id'    => 'required|is_natural_no_zero',
        'course_id'        => 'required|is_natural_no_zero',
        'current_semester' => 'required|is_natural_no_zero|less_than_equal_to[12]',
        'status'           => 'in_list[Active,Inactive,Graduated,Suspended]',
    ];

    public function findFullProfile(int $id): ?array
    {
        return $this->db->table('tbl_students s')
            ->select('s.*, d.departmentname, d.department_code, c.coursename, c.course_code, c.duration, c.total_semesters, c.fee')
            ->join('tbl_department d', 's.department_id = d.id')
            ->join('tbl_course c', 's.course_id = c.id')
            ->where('s.id', $id)
            ->get()
            ->getRowArray() ?: null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listDirectory(array $filters = []): array
    {
        $builder = $this->db->table('tbl_students s')
            ->select('s.*, d.departmentname, c.coursename')
            ->join('tbl_department d', 's.department_id = d.id')
            ->join('tbl_course c', 's.course_id = c.id');

        if (!empty($filters['search'])) {
            $q = trim((string)$filters['search']);
            $builder->groupStart()
                ->like('s.admission_no', $q)
                ->orLike('s.roll_no', $q)
                ->orLike('s.fullname', $q)
                ->orLike('s.email', $q)
                ->groupEnd();
        }
        if (!empty($filters['department_id']) && ctype_digit((string)$filters['department_id'])) {
            $builder->where('s.department_id', (int)$filters['department_id']);
        }
        if (!empty($filters['course_id']) && ctype_digit((string)$filters['course_id'])) {
            $builder->where('s.course_id', (int)$filters['course_id']);
        }
        if (!empty($filters['semester']) && ctype_digit((string)$filters['semester'])) {
            $builder->where('s.current_semester', (int)$filters['semester']);
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['Active', 'Inactive', 'Graduated', 'Suspended'], true)) {
            $builder->where('s.status', $filters['status']);
        }

        return $builder->orderBy('s.id', 'DESC')->get()->getResultArray();
    }
}
