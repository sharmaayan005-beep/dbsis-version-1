<?php

namespace App\Models;

use CodeIgniter\Model;

class FeeStructureModel extends Model
{
    protected $table         = 'tbl_fee_structures';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'course_id', 'semester', 'academic_year', 'fee_title',
        'amount', 'due_date', 'status',
    ];

    protected $validationRules = [
        'course_id'     => 'required|is_natural_no_zero',
        'semester'      => 'required|is_natural_no_zero|less_than_equal_to[12]',
        'academic_year' => 'required|max_length[20]',
        'fee_title'     => 'required|max_length[150]',
        'amount'        => 'required|decimal|greater_than[0]',
        'status'        => 'in_list[Active,Inactive]',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listWithInvoiceCount(string $courseFilter = '', string $semesterFilter = '', string $statusFilter = ''): array
    {
        $builder = $this->db->table('tbl_fee_structures fs')
            ->select('fs.*, c.coursename, COALESCE(ic.invoice_count, 0) AS invoice_count')
            ->join('tbl_course c', 'fs.course_id = c.id')
            ->join('(SELECT fee_structure_id, COUNT(*) AS invoice_count FROM tbl_student_fees WHERE fee_structure_id IS NOT NULL GROUP BY fee_structure_id) ic', 'ic.fee_structure_id = fs.id', 'left');

        if ($courseFilter !== '' && ctype_digit($courseFilter)) {
            $builder->where('fs.course_id', (int)$courseFilter);
        }
        if ($semesterFilter !== '' && ctype_digit($semesterFilter)) {
            $builder->where('fs.semester', (int)$semesterFilter);
        }
        if (in_array($statusFilter, ['Active', 'Inactive'], true)) {
            $builder->where('fs.status', $statusFilter);
        }

        return $builder->orderBy('c.coursename', 'ASC')->orderBy('fs.semester', 'ASC')->orderBy('fs.id', 'DESC')->get()->getResultArray();
    }
}
