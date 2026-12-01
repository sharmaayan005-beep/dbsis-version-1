<?php

namespace App\Models;

use CodeIgniter\Model;

class ExamScheduleModel extends Model
{
    protected $table         = 'tbl_exam_schedules';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'exam_id', 'subject_id', 'exam_date', 'start_time',
        'end_time', 'room_no', 'max_marks', 'pass_marks',
    ];

    protected $validationRules = [
        'exam_id'    => 'required|is_natural_no_zero',
        'subject_id' => 'required|is_natural_no_zero',
        'exam_date'  => 'required|valid_date[Y-m-d]',
        'max_marks'  => 'required|is_natural_no_zero',
        'pass_marks' => 'required|is_natural',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listForExamWithGradedCount(int $examId): array
    {
        return $this->db->query("
            SELECT es.*, s.subject_code, s.subject_name, COALESCE(gc.graded_count, 0) AS graded_count
            FROM tbl_exam_schedules es
            INNER JOIN tbl_subjects s ON es.subject_id = s.id
            LEFT JOIN (
                SELECT exam_id, subject_id, COUNT(*) AS graded_count
                FROM tbl_exam_results
                WHERE exam_id = ?
                GROUP BY exam_id, subject_id
            ) gc ON gc.exam_id = es.exam_id AND gc.subject_id = es.subject_id
            WHERE es.exam_id = ?
            ORDER BY es.exam_date ASC, es.start_time ASC
        ", [$examId, $examId])->getResultArray();
    }
}
