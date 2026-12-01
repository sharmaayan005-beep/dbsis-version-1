<?php

namespace App\Models;

use CodeIgniter\Model;

class LibraryIssueModel extends Model
{
    public const DAILY_FINE_RATE = 5.0;

    protected $table         = 'tbl_library_issues';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'issue_no', 'book_id', 'borrower_type', 'student_id', 'faculty_id',
        'issue_date', 'due_date', 'return_date', 'fine_amount', 'fine_paid',
        'status', 'issued_by_name', 'remarks',
    ];

    protected $validationRules = [
        'issue_no'      => 'required|max_length[40]',
        'book_id'       => 'required|is_natural_no_zero',
        'borrower_type' => 'required|in_list[Student,Faculty]',
        'status'        => 'in_list[Issued,Returned,Lost]',
    ];

    /**
     * @return array{days_late: int, fine_amount: float}
     */
    public static function calculateOverdueFine(string $dueDate, string $returnDate, float $dailyRate = self::DAILY_FINE_RATE): array
    {
        $dueTs = strtotime($dueDate);
        $retTs = strtotime($returnDate);
        if (!$dueTs || !$retTs || $retTs <= $dueTs) {
            return ['days_late' => 0, 'fine_amount' => 0.0];
        }
        $daysLate = max(0, (int)floor(($retTs - $dueTs) / 86400));

        return [
            'days_late'   => $daysLate,
            'fine_amount' => round($daysLate * max(0.0, $dailyRate), 2),
        ];
    }

    public function findDetailedIssue(int $id): ?array
    {
        return $this->db->table('tbl_library_issues i')
            ->select('i.*, b.title AS book_title, b.accession_code, b.author, st.fullname AS student_name, st.admission_no, f.fullname AS faculty_name, f.employee_code')
            ->join('tbl_library_books b', 'i.book_id = b.id')
            ->join('tbl_students st', 'i.student_id = st.id', 'left')
            ->join('tbl_faculty f', 'i.faculty_id = f.id', 'left')
            ->where('i.id', $id)
            ->get()
            ->getRowArray() ?: null;
    }
}
