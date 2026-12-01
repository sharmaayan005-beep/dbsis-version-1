<?php

namespace App\Models;

use CodeIgniter\Model;

class SubjectModel extends Model
{
    protected $table         = 'tbl_subjects';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'subject_code', 'subject_name', 'course_id', 'semester', 'credits',
        'subject_type', 'faculty_id', 'max_marks', 'pass_marks', 'status',
    ];

    protected $validationRules = [
        'subject_code' => 'required|max_length[30]',
        'subject_name' => 'required|max_length[150]',
        'course_id'    => 'required|is_natural_no_zero',
        'semester'     => 'required|is_natural_no_zero|less_than_equal_to[12]',
        'subject_type' => 'in_list[Theory,Practical,Elective]',
        'status'       => 'in_list[Active,Inactive]',
    ];
}
