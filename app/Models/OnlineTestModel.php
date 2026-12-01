<?php

namespace App\Models;

use CodeIgniter\Model;

class OnlineTestModel extends Model
{
    protected $table         = 'tbl_online_tests';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'title', 'course_id', 'semester', 'subject_id', 'description',
        'duration_minutes', 'total_marks', 'pass_marks', 'status', 'created_by_name',
    ];

    protected $validationRules = [
        'title'            => 'required|max_length[150]',
        'course_id'        => 'required|is_natural_no_zero',
        'semester'         => 'required|is_natural_no_zero|less_than_equal_to[12]',
        'duration_minutes' => 'required|is_natural_no_zero',
        'status'           => 'in_list[Draft,Published,Closed]',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listWithStats(): array
    {
        return $this->db->query("
            SELECT t.*, c.coursename, s.subject_code, s.subject_name,
                   COALESCE(qc.q_count, 0) AS q_count,
                   COALESCE(ac.attempt_count, 0) AS attempt_count
            FROM tbl_online_tests t
            INNER JOIN tbl_course c ON t.course_id = c.id
            LEFT JOIN tbl_subjects s ON t.subject_id = s.id
            LEFT JOIN (SELECT test_id, COUNT(*) AS q_count FROM tbl_online_test_questions GROUP BY test_id) qc ON qc.test_id = t.id
            LEFT JOIN (SELECT test_id, COUNT(*) AS attempt_count FROM tbl_online_test_attempts WHERE submitted_at IS NOT NULL GROUP BY test_id) ac ON ac.test_id = t.id
            ORDER BY t.id DESC
        ")->getResultArray();
    }
}
