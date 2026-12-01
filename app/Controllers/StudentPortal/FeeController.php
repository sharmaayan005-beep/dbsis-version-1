<?php

namespace App\Controllers\StudentPortal;

use App\Libraries\FeeService;
use App\Libraries\NotificationService;
use App\Models\FeePaymentModel;
use App\Models\StudentFeeModel;

class FeeController extends PortalBaseController
{
    public function index()
    {
        $student = $this->student();
        $stuId = (int)$student['id'];

        $invoices = (new StudentFeeModel())
            ->where('student_id', $stuId)
            ->orderBy("(status IN ('Pending','Partial'))", 'DESC', false)
            ->orderBy('due_date', 'ASC')
            ->orderBy('id', 'DESC')
            ->findAll();

        $totals = ['billed' => 0.0, 'paid' => 0.0, 'due' => 0.0];
        foreach ($invoices as $inv) {
            if (!in_array($inv['status'], ['Waived', 'Cancelled'], true)) {
                $totals['billed'] += (float)$inv['net_amount'];
                $totals['paid'] += (float)$inv['paid_amount'];
                $totals['due'] += FeeService::calculateBalance((float)$inv['net_amount'], (float)$inv['paid_amount']);
            }
        }

        $payments = $this->db->table('tbl_fee_payments p')
            ->select('p.*, sf.invoice_no, sf.fee_title, sf.semester')
            ->join('tbl_student_fees sf', 'p.student_fee_id = sf.id')
            ->where('p.student_id', $stuId)
            ->orderBy('p.payment_date', 'DESC')->orderBy('p.id', 'DESC')->get()->getResultArray();

        $pageActions = ($totals['due'] > 0
            ? '<a href="' . site_url('student/pay-fee') . '" class="erp-btn erp-btn-success">' . erpIcon('credit-card', 14) . '<span>Pay Pending Fees</span></a>'
            : '') . '<a href="' . site_url('student') . '" class="erp-btn erp-btn-secondary">' . erpIcon('arrow-left', 14) . '<span>Portal Home</span></a>';

        return view('student/fees', [
            'pageTitle'    => 'Fee Info & Receipts',
            'pageSubtitle' => 'View your semester invoices, pending dues, online payment options, and official payment receipts.',
            'pageActions'  => $pageActions,
            'student'      => $student,
            'invoices'     => $invoices,
            'totals'       => $totals,
            'payments'     => $payments,
        ]);
    }

    public function pay()
    {
        $student = $this->student();
        $stuId = (int)$student['id'];
        $feeId = (int)($this->request->getGet('fee_id') ?: $this->request->getPost('student_fee_id'));

        $openInvoices = $this->db->table('tbl_student_fees')
            ->where('student_id', $stuId)
            ->whereIn('status', ['Pending', 'Partial'])
            ->where('net_amount > paid_amount', null, false)
            ->orderBy('due_date', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();

        $selectedInvoice = null;
        if ($feeId > 0) {
            foreach ($openInvoices as $inv) {
                if ((int)$inv['id'] === $feeId) {
                    $selectedInvoice = $inv;
                    break;
                }
            }
        } elseif ($openInvoices) {
            $selectedInvoice = $openInvoices[0];
            $feeId = (int)$selectedInvoice['id'];
        }

        $error = '';
        if ($this->request->getMethod() === 'POST') {
            $postFeeId = (int)$this->request->getPost('student_fee_id');
            $amountPay = round((float)$this->request->getPost('amount_paid'), 2);
            $method = trim((string)($this->request->getPost('payment_method') ?: 'UPI'));
            $txRef = trim((string)$this->request->getPost('transaction_ref'));
            $notes = trim((string)$this->request->getPost('notes'));

            if ($postFeeId < 1 || $amountPay <= 0 || !in_array($method, ['UPI', 'Card', 'Bank Transfer'], true)) {
                $error = 'Select an invoice, positive amount, and online method (UPI, Card, or Bank Transfer).';
            } else {
                try {
                    if ($txRef === '') {
                        $txRef = 'ONL-' . strtoupper(bin2hex(random_bytes(4)));
                    }
                    $res = FeeService::recordPayment(
                        $postFeeId,
                        $amountPay,
                        $method,
                        date('Y-m-d'),
                        $stuId,
                        null,
                        'Student Online Portal',
                        $txRef,
                        $notes !== '' ? $notes : 'Online self-service fee payment'
                    );

                    NotificationService::create([
                        'category'        => 'Fees',
                        'title'           => "Payment Confirmed: {$res['receipt_no']}",
                        'message'         => 'Paid ₹' . number_format($amountPay, 2) . " via {$method} for {$res['invoice']['fee_title']}.",
                        'link_url'        => "student/receipt/{$res['payment_id']}",
                        'target_type'     => 'Student',
                        'target_user_id'  => $stuId,
                        'dedupe_key'      => "stu_pay_{$res['payment_id']}",
                        'created_by_name' => 'Online Fee Desk',
                    ]);

                    $this->setFlash('success', 'Online payment of ₹' . number_format($amountPay, 2) . " confirmed. Receipt: {$res['receipt_no']}");
                    return redirect()->to(site_url('student/receipt/' . $res['payment_id']));
                } catch (\Throwable $e) {
                    $this->db->transRollback();
                    $error = $e->getMessage();
                }
            }
        }

        return view('student/pay_fee', [
            'pageTitle'       => 'Online Fee Payment',
            'pageSubtitle'    => 'Pay your pending semester fees securely via UPI, Card, or Bank Transfer.',
            'pageActions'     => '<a href="' . site_url('student/fees') . '" class="erp-btn erp-btn-secondary">' . erpIcon('arrow-left', 14) . '<span>Back to Fees</span></a>',
            'student'         => $student,
            'openInvoices'    => $openInvoices,
            'selectedInvoice' => $selectedInvoice,
            'feeId'           => $feeId,
            'error'           => $error,
        ]);
    }

    public function receipt(?int $id = null)
    {
        $student = $this->student();
        $stuId = (int)$student['id'];
        $id = $id ?: (int)$this->request->getGet('id');
        if ($id < 1) {
            $this->setFlash('error', 'Invalid receipt ID.');
            return redirect()->to(site_url('student/fees'));
        }

        $receipt = (new FeePaymentModel())->findDetailedReceipt($id, '', $stuId);
        if (!$receipt) {
            $this->setFlash('error', 'Fee receipt not found in your account.');
            return redirect()->to(site_url('student/fees'));
        }

        return view('student/receipt', [
            'pageTitle'    => 'Receipt: ' . $receipt['receipt_no'],
            'pageSubtitle' => 'Official payment receipt for ' . $student['fullname'],
            'pageActions'  => '<a href="' . site_url('student/fees') . '" class="erp-btn erp-btn-secondary no-print">' . erpIcon('arrow-left', 14) . '<span>Back to Fees</span></a>'
                . '<button type="button" onclick="window.print()" class="erp-btn no-print">' . erpIcon('printer', 15) . '<span>Print Receipt</span></button>',
            'student'      => $student,
            'receipt'      => $receipt,
        ]);
    }
}
