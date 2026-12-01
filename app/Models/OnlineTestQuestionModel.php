<?php

namespace App\Models;

use CodeIgniter\Model;

class OnlineTestQuestionModel extends Model
{
    protected $table         = 'tbl_online_test_questions';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'test_id', 'question_text', 'option_a', 'option_b',
        'option_c', 'option_d', 'correct_option', 'marks', 'sort_order',
    ];

    protected $validationRules = [
        'test_id'        => 'required|is_natural_no_zero',
        'question_text'  => 'required',
        'correct_option' => 'required|in_list[A,B,C,D]',
    ];
}
