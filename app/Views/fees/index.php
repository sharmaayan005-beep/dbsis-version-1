<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<section class="erp-stats" aria-label="Financial metrics">
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Total Billed</span><span class="erp-stat-icon"><?= erpIcon('receipt', 15) ?></span></div><div class="erp-stat-number">₹<?= number_format($totalBilled, 2) ?></div><div class="erp-stat-note">Active invoices</div></div>
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Total Collected</span><span class="erp-stat-icon"><?= erpIcon('wallet', 15) ?></span></div><div class="erp-stat-number">₹<?= number_format($totalCollected, 2) ?></div><div class="erp-stat-note"><?= number_format($collectionRate, 1) ?>% collection rate</div></div>
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Pending Dues</span><span class="erp-stat-icon"><?= erpIcon('credit-card', 15) ?></span></div><div class="erp-stat-number">₹<?= number_format($pendingDues, 2) ?></div><div class="erp-stat-note">Outstanding receivables</div></div>
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Overdue Invoices</span><span class="erp-stat-icon"><?= erpIcon('alert-circle', 15) ?></span></div><div class="erp-stat-number"><?= $overdueCount ?></div><div class="erp-stat-note">Past due date</div></div>
</section>

<section class="erp-bento-grid">
    <div class="erp-panel erp-panel-flush">
        <div class="erp-panel-header">
            <h2>Recent Payment Receipts</h2>
            <a href="<?= site_url('fees/receipts') ?>" class="erp-link">View all receipts →</a>
        </div>
        <div class="erp-table-wrap">
            <table class="erp-table">
                <thead><tr><th>Receipt</th><th>Student</th><th class="num">Amount</th><th>Method</th></tr></thead>
                <tbody>
                <?php if ($recentPayments): foreach ($recentPayments as $rp): ?>
                    <tr>
                        <td><a href="<?= site_url('fees/receipt/' . (int)$rp['id']) ?>" style="color:var(--brand);text-decoration:none; font-weight:600;"><?= e($rp['receipt_no']) ?></a><span class="erp-cell-sub"><?= e($rp['payment_date']) ?></span></td>
                        <td><div class="erp-cell-primary"><?= e($rp['fullname']) ?></div><span class="erp-cell-sub"><?= e($rp['fee_title']) ?></span></td>
                        <td class="num"><strong>₹<?= number_format((float)$rp['amount_paid'], 2) ?></strong></td>
                        <td><?= e($rp['payment_method']) ?></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="4"><div class="erp-empty-state"><strong>No payments recorded yet</strong></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="erp-panel erp-panel-flush">
        <div class="erp-panel-header">
            <h2>Priority Open Dues</h2>
            <a href="<?= site_url('fees/dues') ?>" class="erp-link">View all dues →</a>
        </div>
        <div class="erp-table-wrap">
            <table class="erp-table">
                <thead><tr><th>Invoice</th><th>Student</th><th class="num">Balance</th><?php if ($canManage): ?><th>Collect</th><?php endif; ?></tr></thead>
                <tbody>
                <?php if ($topDues): foreach ($topDues as $td): $bal = max(0.0, (float)$td['net_amount'] - (float)$td['paid_amount']); ?>
                    <tr>
                        <td><div class="num" style="text-align:left; font-weight:600;"><?= e($td['invoice_no']) ?></div><span class="erp-cell-sub">Due: <?= e($td['due_date'] ?: '—') ?></span></td>
                        <td><div class="erp-cell-primary"><?= e($td['fullname']) ?></div><span class="erp-cell-sub"><?= e($td['fee_title']) ?></span></td>
                        <td class="num"><strong>₹<?= number_format($bal, 2) ?></strong></td>
                        <?php if ($canManage): ?><td><a href="<?= site_url('fees/collect?fee_id=' . (int)$td['id']) ?>" class="erp-btn erp-btn-sm">Pay</a></td><?php endif; ?>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="<?= $canManage ? 4 : 3 ?>"><div class="erp-empty-state"><strong>All dues cleared</strong></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
