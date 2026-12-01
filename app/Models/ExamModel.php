<?php

namespace App\Models;

use CodeIgniter\Model;

class ExamModel extends Model
{
    protected $table         = 'tbl_exams';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'exam_name', 'exam_type', 'course_id', 'semester',
        'academic_year', 'start_date', 'end_date', 'status',
    ];

    protected $validationRules = [
        'exam_name'     => 'required|max_length[150]',
        'exam_type'     => 'required|in_list[Internal,Midterm,Final,Practical]',
        'course_id'     => 'required|is_natural_no_zero',
        'semester'      => 'required|is_natural_no_zero|less_than_equal_to[12]',
        'academic_year' => 'required|max_length[20]',
        'status'        => 'in_list[Scheduled,Ongoing,Completed,Published]',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listWithCounts(array $filters = []): array
    {
        $builder = $this->db->table('tbl_exams e')
            ->select('e.*, c.coursename, COALESCE(sc.cnt, 0) AS scheduled_papers, COALESCE(rc.cnt, 0) AS graded_entries')
            ->join('tbl_course c', 'e.course_id = c.id')
            ->join('(SELECT exam_id, COUNT(*) AS cnt FROM tbl_exam_schedules GROUP BY exam_id) sc', 'sc.exam_id = e.id', 'left')
            ->join('(SELECT exam_id, COUNT(*) AS cnt FROM tbl_exam_results GROUP BY exam_id) rc', 'rc.exam_id = e.id', 'left');

        if (!empty($filters['course_id']) && ctype_digit((string)$filters['course_id'])) {
            $builder->where('e.course_id', (int)$filters['course_id']);
        }
        if (!empty($filters['semester']) && ctype_digit((string)$filters['semester'])) {
            $builder->where('e.semester', (int)$filters['semester']);
        }
        if (!empty($filters['exam_type']) && in_array($filters['exam_type'], ['Internal', 'Midterm', 'Final', 'Practical'], true)) {
            $builder->where('e.exam_type', $filters['exam_type']);
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['Scheduled', 'Ongoing', 'Completed', 'Published'], true)) {
            $builder->where('e.status', $filters['status']);
        }

        return $builder->orderBy('e.start_date', 'DESC')->orderBy('e.id', 'DESC')->get()->getResultArray();
    }
}
