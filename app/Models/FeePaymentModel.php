<?php

namespace App\Models;

use CodeIgniter\Model;

class FeePaymentModel extends Model
{
    protected $table         = 'tbl_fee_payments';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'receipt_no', 'student_fee_id', 'student_id', 'amount_paid',
        'payment_method', 'transaction_ref', 'payment_date',
        'received_by_user_id', 'received_by_name', 'notes',
    ];

    protected $validationRules = [
        'receipt_no'     => 'required|max_length[40]',
        'student_fee_id' => 'required|is_natural_no_zero',
        'student_id'     => 'required|is_natural_no_zero',
        'payment_method' => 'required|in_list[Cash,UPI,Card,Bank Transfer,Cheque]',
    ];

    public function findDetailedReceipt(?int $id = null, string $receiptNo = '', ?int $studentId = null): ?array
    {
        $builder = $this->db->table('tbl_fee_payments p')
            ->select('p.*, sf.invoice_no, sf.fee_title, sf.academic_year, sf.semester, sf.base_amount, sf.discount_amount, sf.fine_amount, sf.net_amount, sf.paid_amount, sf.status AS invoice_status, st.admission_no, st.fullname, st.email, st.phone, c.coursename, d.departmentname')
            ->join('tbl_student_fees sf', 'p.student_fee_id = sf.id')
            ->join('tbl_students st', 'p.student_id = st.id')
            ->join('tbl_course c', 'sf.course_id = c.id')
            ->join('tbl_department d', 'c.departmentid = d.id', 'left');

        if ($id !== null && $id > 0) {
            $builder->where('p.id', $id);
        } elseif ($receiptNo !== '') {
            $builder->where('p.receipt_no', $receiptNo);
        } else {
            return null;
        }

        if ($studentId !== null) {
            $builder->where('p.student_id', $studentId);
        }

        return $builder->get()->getRowArray() ?: null;
    }
}
