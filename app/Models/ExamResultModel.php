<?php

namespace App\Models;

use CodeIgniter\Model;

class ExamResultModel extends Model
{
    protected $table         = 'tbl_exam_results';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'exam_id', 'subject_id', 'student_id', 'marks_obtained',
        'is_absent', 'grade', 'result_status', 'remarks',
    ];

    protected $validationRules = [
        'exam_id'       => 'required|is_natural_no_zero',
        'subject_id'    => 'required|is_natural_no_zero',
        'student_id'    => 'required|is_natural_no_zero',
        'result_status' => 'required|in_list[Pass,Fail,Absent]',
    ];
}
