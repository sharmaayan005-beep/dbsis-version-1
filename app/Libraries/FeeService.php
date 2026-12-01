<?php

namespace App\Libraries;

use Config\Database;

class FeeService
{
    public static function calculateNetAmount(float $baseAmount, float $discountAmount = 0.0, float $fineAmount = 0.0): float
    {
        return round(max(0.0, $baseAmount - max(0.0, $discountAmount) + max(0.0, $fineAmount)), 2);
    }

    public static function calculateBalance(float $netAmount, float $paidAmount): float
    {
        return round(max(0.0, $netAmount - max(0.0, $paidAmount)), 2);
    }

    public static function resolveInvoiceStatus(float $netAmount, float $paidAmount, string $requestedStatus = 'Pending'): string
    {
        if (in_array($requestedStatus, ['Waived', 'Cancelled'], true)) {
            return $requestedStatus;
        }
        if ($paidAmount >= round($netAmount, 2) && $netAmount > 0) {
            return 'Paid';
        }
        if ($paidAmount > 0.0) {
            return 'Partial';
        }
        return 'Pending';
    }

    /**
     * Split a total program fee across N semesters so the sum equals $totalFee
     * with exact precision.
     *
     * @return array<int, float>
     */
    public static function splitCourseFeeAcrossSemesters(float $totalFee, int $totalSemesters): array
    {
        $n = max(1, $totalSemesters);
        $roundedTotal = round(max(0.0, $totalFee), 2);
        $totalRupees = (int)floor($roundedTotal);
        $remainderPaise = (int)round(($roundedTotal - $totalRupees) * 100);

        if ($remainderPaise === 0) {
            $base = intdiv($totalRupees, $n);
            $rem = $totalRupees % $n;
            $out = [];
            for ($sem = 1; $sem <= $n; $sem++) {
                $out[$sem] = (float)($base + ($sem <= $rem ? 1 : 0));
            }
            return $out;
        }

        $totalPaise = (int)round($roundedTotal * 100);
        $baseP = intdiv($totalPaise, $n);
        $remP = $totalPaise % $n;
        $out = [];
        for ($sem = 1; $sem <= $n; $sem++) {
            $out[$sem] = round(($baseP + ($sem <= $remP ? 1 : 0)) / 100, 2);
        }
        return $out;
    }

    /**
     * Create a single student fee invoice inside a transaction.
     *
     * @return array{id: int, invoice_no: string, net_amount: float}
     */
    public static function createInvoice(array $payload): array
    {
        $db = Database::connect();
        $base = round((float)($payload['base_amount'] ?? 0), 2);
        $discount = round(max(0.0, (float)($payload['discount_amount'] ?? 0)), 2);
        $fine = round(max(0.0, (float)($payload['fine_amount'] ?? 0)), 2);
        $net = self::calculateNetAmount($base, $discount, $fine);

        if ($net <= 0) {
            throw new \RuntimeException('Net payable amount must be greater than zero.');
        }

        $db->transException(true)->transStart();
        $nextSeq = ((int)$db->query("SELECT COALESCE(MAX(id),0) AS m FROM tbl_student_fees FOR UPDATE")->getRow()->m) + 1;
        $invNo = sprintf('INV-%s-%04d', date('Y'), $nextSeq);

        $db->table('tbl_student_fees')->insert([
            'invoice_no'       => $invNo,
            'student_id'       => (int)$payload['student_id'],
            'fee_structure_id' => $payload['fee_structure_id'] ?? null,
            'course_id'        => (int)$payload['course_id'],
            'semester'         => (int)$payload['semester'],
            'academic_year'    => (string)$payload['academic_year'],
            'fee_title'        => (string)$payload['fee_title'],
            'base_amount'      => number_format($base, 2, '.', ''),
            'discount_amount'  => number_format($discount, 2, '.', ''),
            'fine_amount'      => number_format($fine, 2, '.', ''),
            'net_amount'       => number_format($net, 2, '.', ''),
            'paid_amount'      => '0.00',
            'due_date'         => ($payload['due_date'] ?? '') !== '' ? $payload['due_date'] : null,
            'status'           => 'Pending',
            'remarks'          => !empty($payload['remarks']) ? mb_substr((string)$payload['remarks'], 0, 255) : null,
        ]);
        $newId = (int)$db->insertID();
        $db->transComplete();

        return ['id' => $newId, 'invoice_no' => $invNo, 'net_amount' => $net];
    }

    /**
     * Record a fee payment atomically with row-level locking and overpayment protection.
     *
     * @return array{payment_id: int, receipt_no: string, invoice: array<string, mixed>}
     */
    public static function recordPayment(
        int $studentFeeId,
        float $amountPaid,
        string $method,
        string $paymentDate,
        ?int $expectedStudentId = null,
        ?int $receivedByUserId = null,
        string $receivedByName = 'Admin',
        string $txRef = '',
        string $notes = ''
    ): array {
        $db = Database::connect();
        $payAmount = round($amountPaid, 2);
        if ($studentFeeId < 1 || $payAmount <= 0) {
            throw new \RuntimeException('Select an open invoice and positive payment amount.');
        }

        $db->transException(true)->transStart();
        if ($expectedStudentId !== null) {
            $locked = $db->query('SELECT * FROM tbl_student_fees WHERE id = ? AND student_id = ? LIMIT 1 FOR UPDATE', [$studentFeeId, $expectedStudentId])->getRowArray();
        } else {
            $locked = $db->query('SELECT * FROM tbl_student_fees WHERE id = ? LIMIT 1 FOR UPDATE', [$studentFeeId])->getRowArray();
        }

        if (!$locked) {
            throw new \RuntimeException($expectedStudentId !== null ? 'Invoice not found for your account.' : 'Open invoice not found.');
        }
        if (!in_array($locked['status'], ['Pending', 'Partial'], true)) {
            throw new \RuntimeException("This invoice is already {$locked['status']}.");
        }

        $balance = self::calculateBalance((float)$locked['net_amount'], (float)$locked['paid_amount']);
        if ($payAmount > $balance + 0.001) {
            throw new \RuntimeException('Payment exceeds remaining balance (₹' . number_format($balance, 2) . ').');
        }

        $nextSeq = ((int)$db->query('SELECT COALESCE(MAX(id),0) AS m FROM tbl_fee_payments FOR UPDATE')->getRow()->m) + 1;
        $receiptNo = sprintf('RCPT-%s-%04d', date('Y'), $nextSeq);

        $db->table('tbl_fee_payments')->insert([
            'receipt_no'          => $receiptNo,
            'student_fee_id'      => $studentFeeId,
            'student_id'          => (int)$locked['student_id'],
            'amount_paid'         => number_format($payAmount, 2, '.', ''),
            'payment_method'      => $method,
            'transaction_ref'     => $txRef !== '' ? mb_substr($txRef, 0, 100) : null,
            'payment_date'        => $paymentDate,
            'received_by_user_id' => $receivedByUserId,
            'received_by_name'    => mb_substr($receivedByName, 0, 150),
            'notes'               => $notes !== '' ? mb_substr($notes, 0, 255) : null,
        ]);
        $payId = (int)$db->insertID();

        $newPaid = round((float)$locked['paid_amount'] + $payAmount, 2);
        $newStatus = self::resolveInvoiceStatus((float)$locked['net_amount'], $newPaid, (string)$locked['status']);

        $db->table('tbl_student_fees')->where('id', $studentFeeId)->update([
            'paid_amount' => number_format($newPaid, 2, '.', ''),
            'status'      => $newStatus,
        ]);
        $db->transComplete();

        return [
            'payment_id' => $payId,
            'receipt_no' => $receiptNo,
            'invoice'    => $locked,
        ];
    }

    /**
     * @return array{created: int, skipped: int, courses: int}
     */
    public static function syncCourseFeeStructures(
        int $courseId = 0,
        string $academicYear = '2026-27',
        string $feeTitle = 'Semester Fee',
        ?string $baseDueDate = null
    ): array {
        $db = Database::connect();
        $year = trim($academicYear) !== '' ? mb_substr(trim($academicYear), 0, 20) : (date('Y') . '-' . substr((string)(date('Y') + 1), -2));
        $title = trim($feeTitle) !== '' ? mb_substr(trim($feeTitle), 0, 150) : 'Semester Fee';
        $dueStart = ($baseDueDate !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $baseDueDate))
            ? $baseDueDate
            : date('Y-m-d', strtotime('+30 days'));

        $builder = $db->table('tbl_course')
            ->select('id, coursename, total_semesters, fee')
            ->where('status', 'Active');
        if ($courseId > 0) {
            $builder->where('id', $courseId);
        }
        $courses = $builder->orderBy('id', 'ASC')->get()->getResultArray();

        $created = 0;
        $skipped = 0;
        $processedCourses = 0;

        $db->transException(true)->transStart();
        $baseTs = strtotime($dueStart) ?: strtotime('+30 days');
        foreach ($courses as $course) {
            $cid = (int)$course['id'];
            $sems = max(1, (int)$course['total_semesters']);
            $progFee = (float)$course['fee'];
            if ($progFee <= 0) {
                continue;
            }
            $processedCourses++;
            $allocations = self::splitCourseFeeAcrossSemesters($progFee, $sems);

            foreach ($allocations as $sem => $amt) {
                $exists = $db->table('tbl_fee_structures')
                    ->select('id')
                    ->where(['course_id' => $cid, 'semester' => $sem, 'academic_year' => $year, 'fee_title' => $title])
                    ->get()
                    ->getRowArray();

                if ($exists) {
                    $skipped++;
                    continue;
                }

                $semDue = $sem === 1
                    ? $dueStart
                    : date('Y-m-d', strtotime('+' . (($sem - 1) * 6) . ' months', $baseTs));

                $db->table('tbl_fee_structures')->insert([
                    'course_id'     => $cid,
                    'semester'      => $sem,
                    'academic_year' => $year,
                    'fee_title'     => $title,
                    'amount'        => number_format($amt, 2, '.', ''),
                    'due_date'      => $semDue,
                    'status'        => 'Active',
                ]);
                $created++;
            }
        }
        $db->transComplete();

        return [
            'created' => $created,
            'skipped' => $skipped,
            'courses' => $processedCourses,
        ];
    }
}
