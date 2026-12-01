<?php

namespace App\Models;

use CodeIgniter\Model;

class AttendanceSessionModel extends Model
{
    protected $table         = 'tbl_attendance_sessions';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'attendance_date', 'course_id', 'semester', 'subject_id',
        'faculty_id', 'topic', 'marked_by_user_id',
    ];

    protected $validationRules = [
        'attendance_date' => 'required|valid_date[Y-m-d]',
        'course_id'       => 'required|is_natural_no_zero',
        'semester'        => 'required|is_natural_no_zero|less_than_equal_to[12]',
        'subject_id'      => 'required|is_natural_no_zero',
    ];

    /**
     * List attendance sessions with aggregated counts (no correlated subqueries).
     *
     * @return list<array<string, mixed>>
     */
    public function listWithSummary(array $filters = [], int $limit = 50): array
    {
        $builder = $this->db->table('tbl_attendance_sessions a')
            ->select('a.*, c.coursename, s.subject_code, s.subject_name, f.fullname AS faculty_name, COALESCE(rc.total_marked, 0) AS total_marked, COALESCE(rc.present_count, 0) AS present_count')
            ->join('tbl_course c', 'a.course_id = c.id')
            ->join('tbl_subjects s', 'a.subject_id = s.id')
            ->join('tbl_faculty f', 'a.faculty_id = f.id', 'left')
            ->join("(SELECT session_id, COUNT(*) AS total_marked, SUM(CASE WHEN status IN ('Present','Late') THEN 1 ELSE 0 END) AS present_count FROM tbl_attendance_records GROUP BY session_id) rc", 'rc.session_id = a.id', 'left');

        if (!empty($filters['date_from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_from'])) {
            $builder->where('a.attendance_date >=', $filters['date_from']);
        }
        if (!empty($filters['date_to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_to'])) {
            $builder->where('a.attendance_date <=', $filters['date_to']);
        }
        if (!empty($filters['course_id']) && ctype_digit((string)$filters['course_id'])) {
            $builder->where('a.course_id', (int)$filters['course_id']);
        }
        if (!empty($filters['semester']) && ctype_digit((string)$filters['semester'])) {
            $builder->where('a.semester', (int)$filters['semester']);
        }
        if (!empty($filters['subject_id']) && ctype_digit((string)$filters['subject_id'])) {
            $builder->where('a.subject_id', (int)$filters['subject_id']);
        }

        return $builder->orderBy('a.attendance_date', 'DESC')->orderBy('a.id', 'DESC')->limit($limit)->get()->getResultArray();
    }
}
