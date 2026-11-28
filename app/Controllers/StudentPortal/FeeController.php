<?php

namespace App\Controllers\StudentPortal;

use App\Libraries\NotificationService;

class FeeController extends PortalBaseController
{
    public function index()
    {
        $student = $this->student();
        $stuId = (int)$student['id'];

        $invoices = $this->db->table('tbl_student_fees')
            ->where('student_id', $stuId)
            ->orderBy("(status IN ('Pending','Partial'))", 'DESC', false)
            ->orderBy('due_date', 'ASC')->orderBy('id', 'DESC')->get()->getResultArray();

        $totals = ['billed' => 0.0, 'paid' => 0.0, 'due' => 0.0];
        foreach ($invoices as $inv) {
            if (!in_array($inv['status'], ['Waived', 'Cancelled'], true)) {
                $totals['billed'] += (float)$inv['net_amount'];
                $totals['paid'] += (float)$inv['paid_amount'];
                $totals['due'] += max(0.0, (float)$inv['net_amount'] - (float)$inv['paid_amount']);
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
            'pageTitle' => 'Fee Info & Receipts',
            'pageSubtitle' => 'View your semester invoices, pending dues, online payment options, and official payment receipts.',
            'pageActions' => $pageActions,
            'student' => $student,
            'invoices' => $invoices,
            'totals' => $totals,
            'payments' => $payments,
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
                if ((int)$inv['id'] === $feeId) { $selectedInvoice = $inv; break; }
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
                    $this->db->transException(true)->transStart();
                    $lockedInv = $this->db->query("SELECT * FROM tbl_student_fees WHERE id = ? AND student_id = ? LIMIT 1 FOR UPDATE", [$postFeeId, $stuId])->getRowArray();
                    if (!$lockedInv) {
                        throw new \RuntimeException('Invoice not found for your account.');
                    }
                    if (!in_array($lockedInv['status'], ['Pending', 'Partial'], true)) {
                        throw new \RuntimeException("This invoice is already {$lockedInv['status']}.");
                    }
                    $balance = round((float)$lockedInv['net_amount'] - (float)$lockedInv['paid_amount'], 2);
                    if ($amountPay > $balance + 0.001) {
                        throw new \RuntimeException("Payment exceeds remaining balance (₹" . number_format($balance, 2) . ").");
                    }

                    $nextSeq = ((int)$this->db->query("SELECT COALESCE(MAX(id),0) AS m FROM tbl_fee_payments")->getRow()->m) + 1;
                    $rcptNo = sprintf('RCPT-%s-%04d', date('Y'), $nextSeq);
                    if ($txRef === '') $txRef = 'ONL-' . strtoupper(bin2hex(random_bytes(4)));

                    $this->db->table('tbl_fee_payments')->insert([
                        'receipt_no' => $rcptNo,
                        'student_fee_id' => $postFeeId,
                        'student_id' => $stuId,
                        'amount_paid' => number_format($amountPay, 2, '.', ''),
                        'payment_method' => $method,
                        'transaction_ref' => mb_substr($txRef, 0, 80),
                        'payment_date' => date('Y-m-d'),
                        'received_by_user_id' => null,
                        'received_by_name' => 'Student Online Portal',
                        'notes' => $notes !== '' ? mb_substr($notes, 0, 255) : 'Online self-service fee payment',
                    ]);
                    $newPayId = (int)$this->db->insertID();

                    $newPaid = round((float)$lockedInv['paid_amount'] + $amountPay, 2);
                    $newStatus = $newPaid >= round((float)$lockedInv['net_amount'], 2) ? 'Paid' : 'Partial';
                    $this->db->table('tbl_student_fees')->where('id', $postFeeId)->update(['paid_amount' => number_format($newPaid, 2, '.', ''), 'status' => $newStatus]);
                    $this->db->transComplete();

                    NotificationService::create([
                        'category' => 'Fees',
                        'title' => "Payment Confirmed: {$rcptNo}",
                        'message' => "Paid ₹" . number_format($amountPay, 2) . " via {$method} for {$lockedInv['fee_title']}.",
                        'link_url' => "student/receipt/{$newPayId}",
                        'target_type' => 'Student',
                        'target_user_id' => $stuId,
                        'dedupe_key' => "stu_pay_{$newPayId}",
                        'created_by_name' => 'Online Fee Desk',
                    ]);

                    $this->setFlash('success', "Online payment of ₹" . number_format($amountPay, 2) . " confirmed. Receipt: {$rcptNo}");
                    return redirect()->to(site_url('student/receipt/' . $newPayId));
                } catch (\Throwable $e) {
                    $this->db->transRollback();
                    $error = $e->getMessage();
                }
            }
        }

        return view('student/pay_fee', [
            'pageTitle' => 'Online Fee Payment',
            'pageSubtitle' => 'Pay your pending semester fees securely via UPI, Card, or Bank Transfer.',
            'pageActions' => '<a href="' . site_url('student/fees') . '" class="erp-btn erp-btn-secondary">' . erpIcon('arrow-left', 14) . '<span>Back to Fees</span></a>',
            'student' => $student,
            'openInvoices' => $openInvoices,
            'selectedInvoice' => $selectedInvoice,
            'feeId' => $feeId,
            'error' => $error,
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

        $receipt = $this->db->table('tbl_fee_payments p')
            ->select('p.*, sf.invoice_no, sf.fee_title, sf.academic_year, sf.semester, sf.net_amount, sf.paid_amount, sf.status AS invoice_status')
            ->join('tbl_student_fees sf', 'p.student_fee_id = sf.id')
            ->where(['p.id' => $id, 'p.student_id' => $stuId])
            ->get()->getRowArray();

        if (!$receipt) {
            $this->setFlash('error', 'Fee receipt not found in your account.');
            return redirect()->to(site_url('student/fees'));
        }

        return view('student/receipt', [
            'pageTitle' => 'Receipt: ' . $receipt['receipt_no'],
            'pageSubtitle' => 'Official payment receipt for ' . $student['fullname'],
            'pageActions' => '<a href="' . site_url('student/fees') . '" class="erp-btn erp-btn-secondary no-print">' . erpIcon('arrow-left', 14) . '<span>Back to Fees</span></a>'
                . '<button type="button" onclick="window.print()" class="erp-btn no-print">' . erpIcon('receipt', 15) . '<span>Print Receipt</span></button>',
            'student' => $student,
            'receipt' => $receipt,
        ]);
    }
}
