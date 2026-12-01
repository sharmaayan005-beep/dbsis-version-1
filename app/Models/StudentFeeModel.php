<?php

namespace App\Models;

use CodeIgniter\Model;

class StudentFeeModel extends Model
{
    protected $table         = 'tbl_student_fees';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'invoice_no', 'student_id', 'fee_structure_id', 'course_id',
        'semester', 'academic_year', 'fee_title', 'base_amount',
        'discount_amount', 'fine_amount', 'net_amount', 'paid_amount',
        'due_date', 'status', 'remarks',
    ];

    protected $validationRules = [
        'invoice_no' => 'required|max_length[40]',
        'student_id' => 'required|is_natural_no_zero',
        'fee_title'  => 'required|max_length[150]',
        'status'     => 'in_list[Pending,Partial,Paid,Waived,Cancelled]',
    ];

    /**
     * @return array{total_billed: float, total_collected: float, pending_dues: float, overdue_count: int}
     */
    public function getOverviewTotals(): array
    {
        $row = $this->db->query("
            SELECT
                COALESCE(SUM(CASE WHEN status NOT IN ('Waived', 'Cancelled') THEN net_amount ELSE 0 END), 0) AS total_billed,
                COALESCE(SUM(CASE WHEN status NOT IN ('Waived', 'Cancelled') THEN paid_amount ELSE 0 END), 0) AS total_collected,
                COALESCE(SUM(CASE WHEN status IN ('Pending', 'Partial') AND net_amount > paid_amount THEN (net_amount - paid_amount) ELSE 0 END), 0) AS pending_dues,
                SUM(CASE WHEN status IN ('Pending', 'Partial') AND net_amount > paid_amount AND due_date IS NOT NULL AND due_date < CURDATE() THEN 1 ELSE 0 END) AS overdue_count
            FROM tbl_student_fees
        ")->getRowArray() ?? [];

        return [
            'total_billed'    => (float)($row['total_billed'] ?? 0),
            'total_collected' => (float)($row['total_collected'] ?? 0),
            'pending_dues'    => (float)($row['pending_dues'] ?? 0),
            'overdue_count'   => (int)($row['overdue_count'] ?? 0),
        ];
    }

    public function findWithStudent(int $id): ?array
    {
        return $this->db->table('tbl_student_fees sf')
            ->select('sf.*, st.admission_no, st.fullname, c.coursename')
            ->join('tbl_students st', 'sf.student_id = st.id')
            ->join('tbl_course c', 'sf.course_id = c.id')
            ->where('sf.id', $id)
            ->get()
            ->getRowArray() ?: null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function filterInvoices(string $q = '', int $courseId = 0, int $semester = 0, string $statusFilter = 'open', int $limit = 100): array
    {
        $builder = $this->db->table('tbl_student_fees sf')
            ->select('sf.*, st.admission_no, st.fullname, c.coursename')
            ->join('tbl_students st', 'sf.student_id = st.id')
            ->join('tbl_course c', 'sf.course_id = c.id');

        if ($q !== '') {
            $builder->groupStart()
                ->like('sf.invoice_no', $q)
                ->orLike('st.admission_no', $q)
                ->orLike('st.fullname', $q)
                ->orLike('sf.fee_title', $q)
                ->groupEnd();
        }
        if ($courseId > 0) {
            $builder->where('sf.course_id', $courseId);
        }
        if ($semester > 0) {
            $builder->where('sf.semester', $semester);
        }
        if ($statusFilter === 'open') {
            $builder->whereIn('sf.status', ['Pending', 'Partial'])->where('sf.net_amount > sf.paid_amount', null, false);
        } elseif ($statusFilter === 'overdue') {
            $builder->whereIn('sf.status', ['Pending', 'Partial'])
                ->where('sf.net_amount > sf.paid_amount', null, false)
                ->where('sf.due_date IS NOT NULL', null, false)
                ->where('sf.due_date < CURDATE()', null, false);
        } elseif (in_array($statusFilter, ['Paid', 'Waived', 'Cancelled'], true)) {
            $builder->where('sf.status', $statusFilter);
        }

        return $builder->orderBy("(sf.status IN ('Pending','Partial') AND sf.net_amount > sf.paid_amount AND sf.due_date IS NOT NULL AND sf.due_date < CURDATE())", 'DESC', false)
            ->orderBy('sf.due_date', 'ASC')
            ->orderBy('sf.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }
}
