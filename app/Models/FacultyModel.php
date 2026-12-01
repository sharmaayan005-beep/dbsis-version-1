<?php

namespace App\Models;

use CodeIgniter\Model;

class FacultyModel extends Model
{
    protected $table         = 'tbl_faculty';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'employee_code', 'fullname', 'email', 'phone', 'qualification',
        'designation', 'joining_date', 'departmentid', 'status', 'user_id',
    ];

    protected $validationRules = [
        'employee_code' => 'required|max_length[30]',
        'fullname'      => 'required|max_length[150]',
        'email'         => 'required|valid_email|max_length[150]',
        'designation'   => 'required|max_length[100]',
        'departmentid'  => 'required|is_natural_no_zero',
        'status'        => 'in_list[Active,Inactive]',
    ];

    public function findByUserId(int $userId): ?array
    {
        return $this->db->table('tbl_faculty f')
            ->select('f.*, d.departmentname')
            ->join('tbl_department d', 'f.departmentid = d.id', 'left')
            ->where('f.user_id', $userId)
            ->limit(1)
            ->get()
            ->getRowArray() ?: null;
    }
}
