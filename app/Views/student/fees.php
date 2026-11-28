<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<section class="erp-stats" aria-label="Fee summary">
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Total Net Billed</span><span class="erp-stat-icon"><?= erpIcon('wallet', 15) ?></span></div><div class="erp-stat-number">₹<?= number_format($totals['billed'], 2) ?></div><div class="erp-stat-note"><?= count($invoices) ?> invoice(s)</div></div>
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Total Paid</span><span class="erp-stat-icon"><?= erpIcon('check', 15) ?></span></div><div class="erp-stat-number">₹<?= number_format($totals['paid'], 2) ?></div><div class="erp-stat-note"><?= count($payments) ?> payment receipt(s)</div></div>
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Balance Due</span><span class="erp-stat-icon"><?= erpIcon('credit-card', 15) ?></span></div><div class="erp-stat-number">₹<?= number_format($totals['due'], 2) ?></div><div class="erp-stat-note"><?= $totals['due'] > 0 ? 'Online payment available' : 'All dues cleared' ?></div></div>
</section>

<div class="erp-panel erp-panel-flush" style="margin-bottom:16px;">
    <div class="erp-panel-header"><h2>My Fee Invoices</h2></div>
    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Invoice</th><th>Fee Title / Sem</th><th>Due Date</th><th class="num">Net</th><th class="num">Paid</th><th class="num">Balance</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php if ($invoices): foreach ($invoices as $inv): $bal = max(0.0, (float)$inv['net_amount'] - (float)$inv['paid_amount']); ?>
                <tr>
                    <td class="num" style="text-align:left;"><strong><?= e($inv['invoice_no']) ?></strong></td>
                    <td class="erp-cell-primary"><?= e($inv['fee_title']) ?> <small>(Sem <?= (int)$inv['semester'] ?>)</small></td>
                    <td><?= e($inv['due_date'] ?: '—') ?></td>
                    <td class="num">₹<?= number_format((float)$inv['net_amount'], 2) ?></td>
                    <td class="num">₹<?= number_format((float)$inv['paid_amount'], 2) ?></td>
                    <td class="num"><strong>₹<?= number_format($bal, 2) ?></strong></td>
                    <td><span class="erp-badge <?= $inv['status'] === 'Paid' ? 'erp-badge-active' : 'erp-badge-pending' ?>"><?= e($inv['status']) ?></span></td>
                    <td>
                        <?php if (in_array($inv['status'], ['Pending', 'Partial'], true) && $bal > 0): ?>
                            <a href="<?= site_url('student/pay-fee?fee_id=' . (int)$inv['id']) ?>" class="erp-btn erp-btn-sm">Pay Now</a>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="8"><div class="erp-empty-state"><strong>No fee invoices assigned yet</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="erp-panel erp-panel-flush">
    <div class="erp-panel-header"><h2>Payment History &amp; Receipts</h2></div>
    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Receipt #</th><th>Date</th><th>Invoice / Fee</th><th>Method</th><th class="num">Amount</th><th>Receipt</th></tr></thead>
            <tbody>
            <?php if ($payments): foreach ($payments as $p): ?>
                <tr>
                    <td class="num" style="text-align:left;"><strong><?= e($p['receipt_no']) ?></strong></td>
                    <td><?= e($p['payment_date']) ?></td>
                    <td class="erp-cell-primary"><?= e($p['invoice_no']) ?> · <?= e($p['fee_title']) ?></td>
                    <td><?= e($p['payment_method']) ?></td>
                    <td class="num">₹<?= number_format((float)$p['amount_paid'], 2) ?></td>
                    <td><a href="<?= site_url('student/receipt/' . (int)$p['id']) ?>" class="erp-btn erp-btn-info erp-btn-sm">View Receipt</a></td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="6"><div class="erp-empty-state"><strong>No fee payments yet</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
