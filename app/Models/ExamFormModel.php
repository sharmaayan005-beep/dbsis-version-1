<?php

namespace App\Models;

use CodeIgniter\Model;

class ExamFormModel extends Model
{
    protected $table         = 'tbl_exam_forms';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'exam_id', 'student_id', 'form_no', 'fee_cleared_snapshot',
        'attendance_pct_snapshot', 'status', 'remarks', 'submitted_at', 'reviewed_at',
    ];

    protected $validationRules = [
        'exam_id'    => 'required|is_natural_no_zero',
        'student_id' => 'required|is_natural_no_zero',
        'form_no'    => 'required|max_length[40]',
        'status'     => 'in_list[Submitted,Approved,Rejected]',
    ];
}
