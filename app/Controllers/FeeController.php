<?php

namespace App\Controllers;

use App\Libraries\FeeService;
use App\Libraries\NotificationService;
use App\Models\CourseModel;
use App\Models\FeePaymentModel;
use App\Models\FeeStructureModel;
use App\Models\StudentFeeModel;
use App\Models\StudentModel;

class FeeController extends BaseController
{
    public function index()
    {
        $canManage = has_permission('fees.manage');
        $feeModel = new StudentFeeModel();
        $totals = $feeModel->getOverviewTotals();
        $collectionRate = $totals['total_billed'] > 0
            ? round(($totals['total_collected'] / $totals['total_billed']) * 100, 1)
            : 0.0;

        $recentPayments = $this->db->table('tbl_fee_payments p')
            ->select('p.*, st.admission_no, st.fullname, sf.fee_title, sf.invoice_no')
            ->join('tbl_students st', 'p.student_id = st.id')
            ->join('tbl_student_fees sf', 'p.student_fee_id = sf.id')
            ->orderBy('p.payment_date', 'DESC')->orderBy('p.id', 'DESC')->limit(6)->get()->getResultArray();

        $topDues = $feeModel->filterInvoices('', 0, 0, 'open', 6);

        $pageActions = '<a href="' . site_url('fees/dues') . '" class="erp-btn erp-btn-secondary">' . erpIcon('alert-circle', 14) . '<span>Pending Dues</span></a>'
            . '<a href="' . site_url('fees/structures') . '" class="erp-btn erp-btn-secondary">' . erpIcon('sliders', 14) . '<span>Fee Structures</span></a>'
            . ($canManage ? '<a href="' . site_url('fees/collect') . '" class="erp-btn">' . erpIcon('credit-card', 15) . '<span>Record Payment</span></a>' : '');

        return view('fees/index', [
            'pageTitle'      => 'Fee & Finance Overview',
            'pageSubtitle'   => 'Monitor fee collections, pending student dues, and recent payment receipts.',
            'pageActions'    => $pageActions,
            'totalBilled'    => $totals['total_billed'],
            'totalCollected' => $totals['total_collected'],
            'pendingDues'    => $totals['pending_dues'],
            'overdueCount'   => $totals['overdue_count'],
            'collectionRate' => $collectionRate,
            'recentPayments' => $recentPayments,
            'topDues'        => $topDues,
            'canManage'      => $canManage,
        ]);
    }

    public function structures()
    {
        $canManage = has_permission('fees.manage');
        $courseModel = new CourseModel();
        $fsModel = new FeeStructureModel();
        $courses = $courseModel->orderBy('coursename', 'ASC')->findAll();
        $error = '';
        $form = [
            'course_id'     => '',
            'semester'      => '1',
            'academic_year' => date('Y') . '-' . substr((string)(date('Y') + 1), -2),
            'fee_title'     => '',
            'amount'        => '',
            'due_date'      => date('Y-m-d', strtotime('+30 days')),
            'status'        => 'Active',
        ];

        if ($this->request->getMethod() === 'POST' && $canManage) {
            $action = (string)($this->request->getPost('action') ?: 'create');
            if ($action === 'create') {
                foreach (array_keys($form) as $k) {
                    $form[$k] = trim((string)$this->request->getPost($k));
                }
                $courseId = (int)$form['course_id'];
                $semester = (int)$form['semester'];
                $cRow = $courseModel->find($courseId);

                if (!$cRow || $semester < 1 || $semester > (int)$cRow['total_semesters']) {
                    $error = 'Select a valid course and semester within course duration.';
                } elseif ($form['academic_year'] === '' || $form['fee_title'] === '' || !is_numeric($form['amount']) || (float)$form['amount'] <= 0) {
                    $error = 'Academic year, fee title, and positive amount are required.';
                } else {
                    try {
                        $fsModel->insert([
                            'course_id'     => $courseId,
                            'semester'      => $semester,
                            'academic_year' => $form['academic_year'],
                            'fee_title'     => $form['fee_title'],
                            'amount'        => number_format((float)$form['amount'], 2, '.', ''),
                            'due_date'      => $form['due_date'] !== '' ? $form['due_date'] : null,
                            'status'        => in_array($form['status'], ['Active', 'Inactive'], true) ? $form['status'] : 'Active',
                        ]);
                        $this->setFlash('success', "Fee structure '{$form['fee_title']}' created.");
                        return redirect()->to(site_url('fees/structures'));
                    } catch (\Throwable $e) {
                        $error = 'A fee structure with this course, semester, academic year, and title already exists.';
                    }
                }
            } elseif ($action === 'generate_invoices') {
                $fsId = (int)$this->request->getPost('fee_structure_id');
                $fs = $fsModel->where(['id' => $fsId, 'status' => 'Active'])->first();
                if (!$fs) {
                    $this->setFlash('error', 'Active fee structure not found.');
                    return redirect()->to(site_url('fees/structures'));
                }
                $this->db->transException(true)->transStart();
                $stuIds = array_column($this->db->query(
                    "SELECT st.id FROM tbl_students st WHERE st.course_id = ? AND st.current_semester = ? AND st.status = 'Active' AND st.id NOT IN (SELECT sf.student_id FROM tbl_student_fees sf WHERE sf.fee_structure_id = ?) ORDER BY st.id ASC",
                    [(int)$fs['course_id'], (int)$fs['semester'], $fsId]
                )->getResultArray(), 'id');

                $nextSeq = ((int)$this->db->query("SELECT COALESCE(MAX(id),0) AS m FROM tbl_student_fees FOR UPDATE")->getRow()->m) + 1;
                $createdCount = 0;
                foreach ($stuIds as $sid) {
                    $invNo = sprintf('INV-%s-%04d', date('Y'), $nextSeq++);
                    $this->db->table('tbl_student_fees')->insert([
                        'invoice_no'       => $invNo,
                        'student_id'       => (int)$sid,
                        'fee_structure_id' => $fsId,
                        'course_id'        => (int)$fs['course_id'],
                        'semester'         => (int)$fs['semester'],
                        'academic_year'    => $fs['academic_year'],
                        'fee_title'        => $fs['fee_title'],
                        'base_amount'      => $fs['amount'],
                        'discount_amount'  => '0.00',
                        'fine_amount'      => '0.00',
                        'net_amount'       => $fs['amount'],
                        'paid_amount'      => '0.00',
                        'due_date'         => $fs['due_date'],
                        'status'           => 'Pending',
                    ]);
                    $createdCount++;
                }
                $this->db->transComplete();
                $this->setFlash($createdCount > 0 ? 'success' : 'info', $createdCount > 0 ? "Generated $createdCount invoice(s) for '{$fs['fee_title']}'." : 'All active students in that course/semester are already billed.');
                return redirect()->to(site_url('fees/structures'));
            } elseif ($action === 'sync_from_courses') {
                $targetCourseId = (int)$this->request->getPost('sync_course_id');
                $syncYear = trim((string)$this->request->getPost('sync_academic_year'));
                $syncTitle = trim((string)($this->request->getPost('sync_fee_title') ?: 'Semester Fee'));
                $syncDueDate = trim((string)$this->request->getPost('sync_due_date'));

                if ($syncYear === '' || $syncTitle === '') {
                    $error = 'Academic year and fee title are required for syncing course fee structures.';
                } else {
                    $syncRes = FeeService::syncCourseFeeStructures($targetCourseId, $syncYear, $syncTitle, $syncDueDate !== '' ? $syncDueDate : null);
                    $msg = $syncRes['created'] > 0
                        ? "Generated {$syncRes['created']} semester fee structure(s) across {$syncRes['courses']} course(s)."
                        : "All semester structures already exist ({$syncRes['skipped']} skipped).";
                    $this->setFlash($syncRes['created'] > 0 ? 'success' : 'info', $msg);
                    return redirect()->to(site_url('fees/structures' . ($targetCourseId > 0 ? ('?course_id=' . $targetCourseId) : '')));
                }
            }
        }

        $courseCoverage = $this->db->query("
            SELECT c.id, c.coursename, c.duration, c.total_semesters, c.fee AS program_fee, c.status AS course_status,
                   COUNT(fs.id) AS configured_sems,
                   COALESCE(SUM(CASE WHEN fs.status='Active' THEN fs.amount ELSE 0 END), 0) AS configured_total
            FROM tbl_course c LEFT JOIN tbl_fee_structures fs ON fs.course_id = c.id
            GROUP BY c.id, c.coursename, c.duration, c.total_semesters, c.fee, c.status ORDER BY c.id ASC
        ")->getResultArray();

        $courseFilter = trim((string)$this->request->getGet('course_id'));
        $semesterFilter = trim((string)$this->request->getGet('semester'));
        $statusFilter = trim((string)$this->request->getGet('status'));

        $structures = $fsModel->listWithInvoiceCount($courseFilter, $semesterFilter, $statusFilter);

        return view('fees/structures', [
            'pageTitle'      => 'Fee Structures',
            'pageSubtitle'   => 'Define semester fee plans, sync course program fees, and batch-generate student invoices.',
            'pageActions'    => '<a href="' . site_url('fees/dues') . '" class="erp-btn erp-btn-secondary">' . erpIcon('alert-circle', 14) . '<span>Pending Dues</span></a>'
                . '<a href="' . site_url('fees') . '" class="erp-btn erp-btn-secondary">' . erpIcon('arrow-left', 14) . '<span>Finance Overview</span></a>',
            'courses'        => $courses,
            'courseCoverage' => $courseCoverage,
            'structures'     => $structures,
            'form'           => $form,
            'courseFilter'   => $courseFilter,
            'semesterFilter' => $semesterFilter,
            'statusFilter'   => $statusFilter,
            'canManage'      => $canManage,
            'error'          => $error,
        ]);
    }

    public function structureEdit(int $id)
    {
        $fs = $this->db->table('tbl_fee_structures fs')->select('fs.*, c.coursename')->join('tbl_course c', 'fs.course_id = c.id')->where('fs.id', $id)->get()->getRowArray();
        if (!$fs) {
            $this->setFlash('error', 'Fee structure not found.');
            return redirect()->to(site_url('fees/structures'));
        }
        $fsModel = new FeeStructureModel();
        $error = '';
        if ($this->request->getMethod() === 'POST') {
            $fs['fee_title'] = trim((string)$this->request->getPost('fee_title'));
            $fs['amount'] = trim((string)$this->request->getPost('amount'));
            $fs['due_date'] = trim((string)$this->request->getPost('due_date'));
            $fs['status'] = trim((string)($this->request->getPost('status') ?: 'Active'));
            if ($fs['fee_title'] === '' || !is_numeric($fs['amount']) || (float)$fs['amount'] <= 0) {
                $error = 'Valid fee title and positive amount are required.';
            } else {
                try {
                    $fsModel->update($id, [
                        'fee_title' => $fs['fee_title'],
                        'amount'    => number_format((float)$fs['amount'], 2, '.', ''),
                        'due_date'  => $fs['due_date'] !== '' ? $fs['due_date'] : null,
                        'status'    => in_array($fs['status'], ['Active', 'Inactive'], true) ? $fs['status'] : 'Active',
                    ]);
                    $this->setFlash('success', "Fee structure '{$fs['fee_title']}' updated.");
                    return redirect()->to(site_url('fees/structures'));
                } catch (\Throwable $e) {
                    $error = 'A fee structure with that title already exists for this course/semester/year.';
                }
            }
        }
        return view('fees/structure_edit', [
            'pageTitle'    => 'Edit Fee Structure',
            'pageSubtitle' => $fs['coursename'] . ' · Semester ' . (int)$fs['semester'] . ' (' . $fs['academic_year'] . ')',
            'fs'           => $fs,
            'error'        => $error,
        ]);
    }

    public function structureDelete()
    {
        $id = (int)$this->request->getPost('id');
        if ($id > 0) {
            (new FeeStructureModel())->delete($id);
            $this->setFlash('success', 'Fee structure deleted successfully.');
        }
        return redirect()->to(site_url('fees/structures'));
    }

    public function assign()
    {
        $studentModel = new StudentModel();
        $students = $this->db->table('tbl_students st')
            ->select('st.id, st.admission_no, st.fullname, st.course_id, st.current_semester, c.coursename')
            ->join('tbl_course c', 'st.course_id = c.id')
            ->where('st.status', 'Active')
            ->orderBy('st.fullname', 'ASC')
            ->get()
            ->getResultArray();
        $error = '';
        $form = [
            'student_id'      => (string)$this->request->getGet('student_id'),
            'academic_year'   => date('Y') . '-' . substr((string)(date('Y') + 1), -2),
            'fee_title'       => '',
            'base_amount'     => '',
            'discount_amount' => '0.00',
            'fine_amount'     => '0.00',
            'due_date'        => date('Y-m-d', strtotime('+15 days')),
            'remarks'         => '',
        ];

        if ($this->request->getMethod() === 'POST') {
            foreach (array_keys($form) as $k) {
                $form[$k] = trim((string)$this->request->getPost($k));
            }
            if ($form['discount_amount'] === '') {
                $form['discount_amount'] = '0';
            }
            if ($form['fine_amount'] === '') {
                $form['fine_amount'] = '0';
            }
            $studentId = (int)$form['student_id'];
            $stuRow = $studentModel->find($studentId);

            if (!$stuRow || $form['fee_title'] === '' || !is_numeric($form['base_amount']) || (float)$form['base_amount'] <= 0) {
                $error = 'Active student, fee title, and positive base amount are required.';
            } elseif ((float)$form['discount_amount'] < 0 || (float)$form['fine_amount'] < 0) {
                $error = 'Discount and fine cannot be negative.';
            } else {
                try {
                    $created = FeeService::createInvoice([
                        'student_id'       => $studentId,
                        'fee_structure_id' => null,
                        'course_id'        => (int)$stuRow['course_id'],
                        'semester'         => (int)$stuRow['current_semester'],
                        'academic_year'    => $form['academic_year'],
                        'fee_title'        => $form['fee_title'],
                        'base_amount'      => (float)$form['base_amount'],
                        'discount_amount'  => (float)$form['discount_amount'],
                        'fine_amount'      => (float)$form['fine_amount'],
                        'due_date'         => $form['due_date'],
                        'remarks'          => $form['remarks'],
                    ]);
                    $this->setFlash('success', "Invoice {$created['invoice_no']} assigned to {$stuRow['fullname']}.");
                    return redirect()->to(site_url('fees/collect?fee_id=' . $created['id']));
                } catch (\Throwable $e) {
                    $error = $e->getMessage();
                }
            }
        }

        return view('fees/assign', [
            'pageTitle'    => 'Assign Custom Fee',
            'pageSubtitle' => 'Create an individual fee invoice with optional discount or fine for a student.',
            'students'     => $students,
            'form'         => $form,
            'error'        => $error,
        ]);
    }

    public function invoiceEdit(int $id)
    {
        $feeModel = new StudentFeeModel();
        $invoice = $feeModel->findWithStudent($id);
        if (!$invoice) {
            $this->setFlash('error', 'Invoice not found.');
            return redirect()->to(site_url('fees/dues'));
        }
        $error = '';
        if ($this->request->getMethod() === 'POST') {
            $discount = trim((string)($this->request->getPost('discount_amount') ?: '0'));
            $fine = trim((string)($this->request->getPost('fine_amount') ?: '0'));
            $dueDate = trim((string)$this->request->getPost('due_date'));
            $status = (string)($this->request->getPost('status') ?: $invoice['status']);
            $remarks = trim((string)$this->request->getPost('remarks'));

            if (!is_numeric($discount) || (float)$discount < 0 || !is_numeric($fine) || (float)$fine < 0) {
                $error = 'Discount and fine amounts cannot be negative.';
            } else {
                $base = (float)$invoice['base_amount'];
                $paid = (float)$invoice['paid_amount'];
                $newNet = FeeService::calculateNetAmount($base, (float)$discount, (float)$fine);
                if (in_array($status, ['Waived', 'Cancelled'], true) && $paid > 0) {
                    $error = 'Cannot waive or cancel an invoice that already has recorded payments.';
                } elseif ($newNet < $paid) {
                    $error = 'Net invoice amount cannot be less than already paid amount.';
                } else {
                    $resolvedStatus = FeeService::resolveInvoiceStatus($newNet, $paid, $status);
                    $this->db->transException(true)->transStart();
                    $feeModel->update($id, [
                        'discount_amount' => number_format((float)$discount, 2, '.', ''),
                        'fine_amount'     => number_format((float)$fine, 2, '.', ''),
                        'net_amount'      => number_format($newNet, 2, '.', ''),
                        'due_date'        => $dueDate !== '' ? $dueDate : null,
                        'status'          => $resolvedStatus,
                        'remarks'         => $remarks !== '' ? mb_substr($remarks, 0, 255) : null,
                    ]);
                    $this->db->transComplete();
                    $this->setFlash('success', "Invoice {$invoice['invoice_no']} updated.");
                    return redirect()->to(site_url('fees/dues'));
                }
            }
            $invoice['discount_amount'] = $discount;
            $invoice['fine_amount'] = $fine;
            $invoice['due_date'] = $dueDate;
            $invoice['status'] = $status;
            $invoice['remarks'] = $remarks;
        }
        return view('fees/invoice_edit', [
            'pageTitle'    => 'Adjust Invoice: ' . $invoice['invoice_no'],
            'pageSubtitle' => $invoice['fullname'] . ' (' . $invoice['admission_no'] . ') · ' . $invoice['fee_title'],
            'invoice'      => $invoice,
            'error'        => $error,
        ]);
    }

    public function dues()
    {
        $canManage = has_permission('fees.manage');
        $q = trim((string)$this->request->getGet('q'));
        $courseId = (int)$this->request->getGet('course_id');
        $semester = (int)$this->request->getGet('semester');
        $statusFilter = trim((string)($this->request->getGet('status') ?: 'open'));
        if ($this->request->getGet('overdue') === '1') {
            $statusFilter = 'overdue';
        }
        if (!in_array($statusFilter, ['open', 'overdue', 'Paid', 'Waived', 'Cancelled', 'all'], true)) {
            $statusFilter = 'open';
        }

        $courses = (new CourseModel())->orderBy('coursename', 'ASC')->findAll();
        $invoices = (new StudentFeeModel())->filterInvoices($q, $courseId, $semester, $statusFilter, 100);

        return view('fees/dues', [
            'pageTitle'    => 'Pending Dues & Invoices',
            'pageSubtitle' => 'Track outstanding student balances, overdue fees, and invoice adjustments.',
            'pageActions'  => ($canManage ? '<a href="' . site_url('fees/assign') . '" class="erp-btn erp-btn-secondary">' . erpIcon('plus', 14) . '<span>Assign Custom Fee</span></a><a href="' . site_url('fees/collect') . '" class="erp-btn">' . erpIcon('credit-card', 15) . '<span>Collect Fee</span></a>' : ''),
            'courses'      => $courses,
            'invoices'     => $invoices,
            'q'            => $q,
            'courseId'     => $courseId,
            'semester'     => $semester,
            'statusFilter' => $statusFilter,
            'canManage'    => $canManage,
        ]);
    }

    public function collect()
    {
        $feeId = (int)($this->request->getGet('fee_id') ?: $this->request->getPost('student_fee_id'));
        $studentId = (int)($this->request->getGet('student_id') ?: $this->request->getPost('quick_student_id'));
        $error = '';
        $feeModel = new StudentFeeModel();

        if ($this->request->getMethod() === 'POST' && $this->request->getPost('action') === 'quick_invoice') {
            $qStudentId = (int)$this->request->getPost('quick_student_id');
            $qStructId = (int)$this->request->getPost('quick_structure_id');
            $stuRow = (new StudentModel())->where(['id' => $qStudentId, 'status' => 'Active'])->first();
            $fsRow = (new FeeStructureModel())->where(['id' => $qStructId, 'status' => 'Active'])->first();

            if (!$stuRow || !$fsRow || (int)$fsRow['course_id'] !== (int)$stuRow['course_id']) {
                $error = 'Select an active student and matching course fee structure.';
            } else {
                $existing = $feeModel->where(['student_id' => $qStudentId, 'fee_structure_id' => $qStructId])->first();
                if ($existing) {
                    $this->setFlash('info', "Loaded existing invoice {$existing['invoice_no']} ({$existing['status']}).");
                    return redirect()->to(site_url('fees/collect?fee_id=' . (int)$existing['id']));
                }
                $created = FeeService::createInvoice([
                    'student_id'       => $qStudentId,
                    'fee_structure_id' => $qStructId,
                    'course_id'        => (int)$fsRow['course_id'],
                    'semester'         => (int)$fsRow['semester'],
                    'academic_year'    => $fsRow['academic_year'],
                    'fee_title'        => $fsRow['fee_title'],
                    'base_amount'      => (float)$fsRow['amount'],
                    'due_date'         => $fsRow['due_date'],
                ]);
                $this->setFlash('success', "Generated invoice {$created['invoice_no']} for {$stuRow['fullname']}.");
                return redirect()->to(site_url('fees/collect?fee_id=' . $created['id']));
            }
        } elseif ($this->request->getMethod() === 'POST') {
            $postFeeId = (int)$this->request->getPost('student_fee_id');
            $payAmount = round((float)$this->request->getPost('amount_paid'), 2);
            $method = (string)($this->request->getPost('payment_method') ?: 'Cash');
            $payDate = trim((string)($this->request->getPost('payment_date') ?: date('Y-m-d')));
            $txRef = trim((string)$this->request->getPost('transaction_ref'));
            $notes = trim((string)$this->request->getPost('notes'));
            $allowedMethods = ['Cash', 'UPI', 'Card', 'Bank Transfer', 'Cheque'];

            if ($postFeeId < 1 || $payAmount <= 0 || !in_array($method, $allowedMethods, true)) {
                $error = 'Select an open invoice, positive amount, and valid payment method.';
            } else {
                try {
                    $res = FeeService::recordPayment(
                        $postFeeId,
                        $payAmount,
                        $method,
                        $payDate,
                        null,
                        $this->session->get('user_id') ? (int)$this->session->get('user_id') : null,
                        (string)($this->session->get('admin_name') ?? 'Admin'),
                        $txRef,
                        $notes
                    );

                    NotificationService::create([
                        'category'        => 'Fees',
                        'title'           => "Fee payment {$res['receipt_no']} recorded",
                        'message'         => '₹' . number_format($payAmount, 2) . " received via {$method} for {$res['invoice']['invoice_no']}",
                        'link_url'        => 'fees/receipt/' . $res['payment_id'],
                        'target_type'     => 'All',
                        'created_by_name' => (string)($this->session->get('admin_name') ?? 'Admin'),
                    ]);
                    $this->setFlash('success', "Payment recorded! Receipt {$res['receipt_no']} generated.");
                    return redirect()->to(site_url('fees/receipt/' . $res['payment_id']));
                } catch (\Throwable $e) {
                    $this->db->transRollback();
                    $error = $e->getMessage();
                }
            }
        }

        $selectedInvoice = null;
        $paymentHistory = [];
        if ($feeId > 0) {
            $selectedInvoice = $feeModel->findWithStudent($feeId);
        } elseif ($studentId > 0) {
            $selectedInvoice = $this->db->table('tbl_student_fees sf')
                ->select('sf.*, st.admission_no, st.fullname, c.coursename')
                ->join('tbl_students st', 'sf.student_id = st.id')
                ->join('tbl_course c', 'sf.course_id = c.id')
                ->where('sf.student_id', $studentId)
                ->whereIn('sf.status', ['Pending', 'Partial'])
                ->where('sf.net_amount > sf.paid_amount', null, false)
                ->orderBy('sf.due_date', 'ASC')
                ->get()
                ->getRowArray();
            if ($selectedInvoice) {
                $feeId = (int)$selectedInvoice['id'];
            }
        }
        if ($selectedInvoice && $feeId > 0) {
            $paymentHistory = (new FeePaymentModel())->where('student_fee_id', $feeId)->orderBy('payment_date', 'DESC')->findAll();
        }

        $openInvoices = $feeModel->filterInvoices('', 0, 0, 'open', 200);
        $activeStudents = $this->db->table('tbl_students st')->select('st.id, st.admission_no, st.fullname, c.coursename')->join('tbl_course c', 'st.course_id = c.id')->where('st.status', 'Active')->orderBy('st.fullname', 'ASC')->get()->getResultArray();
        $activeStructures = (new FeeStructureModel())->where('status', 'Active')->orderBy('course_id', 'ASC')->orderBy('semester', 'ASC')->findAll();

        return view('fees/collect', [
            'pageTitle'        => 'Collect Fee Payment',
            'pageSubtitle'     => 'Record full or partial student fee payments and issue official receipts.',
            'pageActions'      => '<a href="' . site_url('fees/dues') . '" class="erp-btn erp-btn-secondary">' . erpIcon('arrow-left', 14) . '<span>Pending Dues</span></a>',
            'selectedInvoice'  => $selectedInvoice,
            'paymentHistory'   => $paymentHistory,
            'openInvoices'     => $openInvoices,
            'activeStudents'   => $activeStudents,
            'activeStructures' => $activeStructures,
            'error'            => $error,
        ]);
    }

    public function receipts()
    {
        $q = trim((string)$this->request->getGet('q'));
        $method = trim((string)$this->request->getGet('method'));
        $dateFrom = trim((string)$this->request->getGet('date_from'));
        $dateTo = trim((string)$this->request->getGet('date_to'));

        $builder = $this->db->table('tbl_fee_payments p')
            ->select('p.*, sf.invoice_no, sf.fee_title, st.admission_no, st.fullname')
            ->join('tbl_student_fees sf', 'p.student_fee_id = sf.id')
            ->join('tbl_students st', 'p.student_id = st.id');

        if ($q !== '') {
            $builder->groupStart()->like('p.receipt_no', $q)->orLike('sf.invoice_no', $q)->orLike('st.admission_no', $q)->orLike('st.fullname', $q)->orLike('p.transaction_ref', $q)->groupEnd();
        }
        if (in_array($method, ['Cash', 'UPI', 'Card', 'Bank Transfer', 'Cheque'], true)) {
            $builder->where('p.payment_method', $method);
        }
        if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $builder->where('p.payment_date >=', $dateFrom);
        }
        if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $builder->where('p.payment_date <=', $dateTo);
        }

        $receipts = $builder->orderBy('p.payment_date', 'DESC')->orderBy('p.id', 'DESC')->limit(100)->get()->getResultArray();
        $totalAmount = array_sum(array_map(static fn($r) => (float)$r['amount_paid'], $receipts));

        return view('fees/receipts', [
            'pageTitle'    => 'Fee Payment Receipts',
            'pageSubtitle' => 'Audit collected transactions, filter by method or date range, and print official receipts.',
            'pageActions'  => '<a href="' . site_url('fees/dues') . '" class="erp-btn erp-btn-secondary">' . erpIcon('alert-circle', 14) . '<span>Pending Dues</span></a>'
                . (has_permission('fees.manage') ? '<a href="' . site_url('fees/collect') . '" class="erp-btn">' . erpIcon('credit-card', 15) . '<span>Record Payment</span></a>' : ''),
            'receipts'     => $receipts,
            'totalAmount'  => $totalAmount,
            'q'            => $q,
            'method'       => $method,
            'dateFrom'     => $dateFrom,
            'dateTo'       => $dateTo,
        ]);
    }

    public function receipt(?int $id = null)
    {
        $id = $id ?: (int)$this->request->getGet('id');
        $receiptNoParam = trim((string)$this->request->getGet('receipt_no'));
        $receipt = (new FeePaymentModel())->findDetailedReceipt($id > 0 ? $id : null, $receiptNoParam);

        if (!$receipt) {
            $this->setFlash('error', $id < 1 && $receiptNoParam === '' ? 'Invalid receipt identifier.' : 'Fee receipt not found.');
            return redirect()->to(site_url('fees/receipts'));
        }

        $pageActions = '<a href="' . site_url('fees/receipts') . '" class="erp-btn erp-btn-secondary no-print">' . erpIcon('arrow-left', 14) . '<span>All Receipts</span></a>'
            . '<a href="' . site_url('students/profile/' . (int)$receipt['student_id']) . '" class="erp-btn erp-btn-secondary no-print">' . erpIcon('user-check', 14) . '<span>Student Profile</span></a>'
            . '<button type="button" onclick="window.print()" class="erp-btn no-print">' . erpIcon('printer', 15) . '<span>Print Receipt</span></button>';

        return view('fees/receipt', [
            'pageTitle'    => 'Receipt: ' . $receipt['receipt_no'],
            'pageSubtitle' => 'Official fee payment receipt for ' . $receipt['fullname'] . ' (' . $receipt['admission_no'] . ').',
            'pageActions'  => $pageActions,
            'receipt'      => $receipt,
        ]);
    }
}
