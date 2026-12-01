<?php

namespace App\Models;

use CodeIgniter\Model;

class OnlineTestAttemptModel extends Model
{
    protected $table         = 'tbl_online_test_attempts';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'test_id', 'student_id', 'answers_json', 'score', 'max_score',
        'percentage', 'result_status', 'started_at', 'submitted_at',
    ];
}
