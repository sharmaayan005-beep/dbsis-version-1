<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<?php $balanceDue = max(0.0, round((float)$receipt['net_amount'] - (float)$receipt['paid_amount'], 2)); ?>
<div class="erp-panel erp-receipt-sheet" style="max-width:760px; margin:0 auto; padding:28px;">
    <div class="erp-panel-header">
        <div>
            <h2>DBSIS Official Fee Receipt</h2>
            <p class="erp-panel-subtitle" style="margin:2px 0 0;">Receipt No: <strong class="num"><?= e($receipt['receipt_no']) ?></strong></p>
        </div>
        <span class="erp-badge erp-badge-active"><?= e($receipt['invoice_status']) ?></span>
    </div>

    <div class="erp-detail-grid" style="margin-bottom:16px;">
        <div class="erp-detail-item"><small>Student Name</small><strong><?= e($student['fullname']) ?></strong></div>
        <div class="erp-detail-item"><small>Admission No</small><strong class="num" style="text-align:left;"><?= e($student['admission_no']) ?></strong></div>
        <div class="erp-detail-item"><small>Course / Semester</small><strong><?= e($student['coursename']) ?> · Sem <?= (int)$receipt['semester'] ?></strong></div>
        <div class="erp-detail-item"><small>Invoice No</small><strong class="num" style="text-align:left;"><?= e($receipt['invoice_no']) ?></strong></div>
        <div class="erp-detail-item"><small>Fee Particulars</small><strong><?= e($receipt['fee_title']) ?> (<?= e($receipt['academic_year']) ?>)</strong></div>
        <div class="erp-detail-item"><small>Payment Date &amp; Method</small><strong><?= e($receipt['payment_date']) ?> · <?= e($receipt['payment_method']) ?></strong></div>
        <div class="erp-detail-item"><small>Transaction Ref</small><strong class="num" style="text-align:left;"><?= e($receipt['transaction_ref'] ?: '—') ?></strong></div>
        <div class="erp-detail-item"><small>Amount Paid</small><strong class="num" style="text-align:left; font-size:18px; color:var(--brand);">₹<?= number_format((float)$receipt['amount_paid'], 2) ?></strong></div>
        <div class="erp-detail-item"><small>Remaining Balance on Invoice</small><strong class="num" style="text-align:left;">₹<?= number_format($balanceDue, 2) ?></strong></div>
    </div>
</div>
<?= $this->endSection() ?>
