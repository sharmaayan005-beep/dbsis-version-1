<?php

namespace App\Models;

use CodeIgniter\Model;

class TimetableModel extends Model
{
    protected $table         = 'tbl_timetable';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'course_id', 'semester', 'subject_id', 'faculty_id',
        'day_of_week', 'start_time', 'end_time', 'room_no', 'status',
    ];

    protected $validationRules = [
        'course_id'   => 'required|is_natural_no_zero',
        'semester'    => 'required|is_natural_no_zero|less_than_equal_to[12]',
        'subject_id'  => 'required|is_natural_no_zero',
        'day_of_week' => 'required|in_list[Monday,Tuesday,Wednesday,Thursday,Friday,Saturday]',
        'status'      => 'in_list[Active,Inactive]',
    ];
}
