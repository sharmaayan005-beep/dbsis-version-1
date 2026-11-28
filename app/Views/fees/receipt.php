<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<?php
$netAmount = round((float)$receipt['net_amount'], 2);
$paidTotal = round((float)$receipt['paid_amount'], 2);
$thisPaid = round((float)$receipt['amount_paid'], 2);
$balanceDue = max(0.0, round($netAmount - $paidTotal, 2));
?>
<div class="erp-panel erp-receipt-sheet" style="max-width:840px; margin:0 auto; padding:28px;">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:16px; padding-bottom:20px; border-bottom:2px solid var(--border-subtle); flex-wrap:wrap;">
        <div>
            <div style="font-size:12px; letter-spacing:.08em; text-transform:uppercase; color:var(--text-muted); font-weight:600;">DBSIS College ERP</div>
            <h2 style="margin:4px 0 0; font-size:22px;">Official Fee Payment Receipt</h2>
            <p class="erp-panel-subtitle" style="margin:4px 0 0;">Computer-generated academic fee acknowledgement</p>
        </div>
        <div style="text-align:right;">
            <div style="font-size:12px; color:var(--text-muted);">Receipt Number</div>
            <div style="font-size:18px; font-weight:700; font-variant-numeric:tabular-nums;"><?= e($receipt['receipt_no']) ?></div>
            <div style="font-size:13px; margin-top:4px;">Date: <strong><?= e($receipt['payment_date']) ?></strong></div>
            <div style="margin-top:6px;">
                <span class="erp-badge <?= $receipt['invoice_status'] === 'Paid' ? 'erp-badge-active' : 'erp-badge-pending' ?>">
                    Invoice <?= e($receipt['invoice_status']) ?>
                </span>
            </div>
        </div>
    </div>

    <div class="erp-detail-grid" style="margin:20px 0;">
        <div class="erp-detail-item"><small>Student Name</small><strong><?= e($receipt['fullname']) ?></strong></div>
        <div class="erp-detail-item"><small>Admission Number</small><strong><?= e($receipt['admission_no']) ?></strong></div>
        <div class="erp-detail-item"><small>Program / Semester</small><strong><?= e($receipt['coursename']) ?> · Sem <?= (int)$receipt['semester'] ?></strong></div>
        <div class="erp-detail-item"><small>Invoice Reference</small><strong><?= e($receipt['invoice_no']) ?> · <?= e($receipt['fee_title']) ?></strong></div>
        <div class="erp-detail-item"><small>Payment Method</small><strong><?= e($receipt['payment_method']) ?><?= !empty($receipt['transaction_ref']) ? ' (' . e($receipt['transaction_ref']) . ')' : '' ?></strong></div>
        <div class="erp-detail-item"><small>Received By</small><strong><?= e($receipt['received_by_name'] ?: 'System') ?></strong></div>
    </div>

    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Description</th><th class="num">Amount</th></tr></thead>
            <tbody>
                <tr><td>Invoice Net Payable (<?= e($receipt['academic_year']) ?>)</td><td class="num">₹<?= number_format($netAmount, 2) ?></td></tr>
                <tr><td><strong>Amount Paid (This Receipt)</strong></td><td class="num"><strong style="color:var(--brand); font-size:16px;">₹<?= number_format($thisPaid, 2) ?></strong></td></tr>
                <tr><td>Total Paid Against Invoice</td><td class="num">₹<?= number_format($paidTotal, 2) ?></td></tr>
                <tr><td>Remaining Balance Due</td><td class="num"><strong>₹<?= number_format($balanceDue, 2) ?></strong></td></tr>
            </tbody>
        </table>
    </div>
    <?php if (!empty($receipt['notes'])): ?>
        <p style="margin-top:14px; font-size:13px; color:var(--text-muted);">Notes: <?= e($receipt['notes']) ?></p>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
