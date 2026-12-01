<?php

namespace App\Models;

use CodeIgniter\Model;

class AttendanceRecordModel extends Model
{
    protected $table         = 'tbl_attendance_records';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['session_id', 'student_id', 'status', 'remarks'];

    protected $validationRules = [
        'session_id' => 'required|is_natural_no_zero',
        'student_id' => 'required|is_natural_no_zero',
        'status'     => 'required|in_list[Present,Absent,Late,Excused]',
    ];

    /**
     * @return array{total: int, attended: int, pct: float}
     */
    public function getOverallSummary(): array
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS t, SUM(CASE WHEN status IN ('Present','Late') THEN 1 ELSE 0 END) AS a FROM tbl_attendance_records"
        )->getRowArray() ?? [];
        $total = (int)($row['t'] ?? 0);
        $attended = (int)($row['a'] ?? 0);

        return [
            'total'    => $total,
            'attended' => $attended,
            'pct'      => $total > 0 ? round(($attended / $total) * 100, 1) : 0.0,
        ];
    }
}
