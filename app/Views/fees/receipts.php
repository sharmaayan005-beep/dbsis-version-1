<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<section class="erp-stats" style="margin-bottom:16px;">
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Matching Receipts</span></div><div class="erp-stat-number"><?= count($receipts) ?></div></div>
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Total Collected (Shown)</span></div><div class="erp-stat-number">₹<?= number_format($totalAmount, 2) ?></div></div>
</section>

<div class="erp-panel erp-panel-flush">
    <div class="erp-toolbar">
        <form method="GET" action="<?= site_url('fees/receipts') ?>" class="erp-filter-bar">
            <div class="erp-search-input-wrap"><?= erpIcon('search', 15) ?><input type="text" name="q" placeholder="Receipt #, invoice #, student, ref..." value="<?= e($q) ?>"></div>
            <select name="method">
                <option value="">All Methods</option>
                <?php foreach (['Cash', 'UPI', 'Card', 'Bank Transfer', 'Cheque'] as $m): ?>
                    <option value="<?= e($m) ?>" <?= $method === $m ? 'selected' : '' ?>><?= e($m) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="date" name="date_from" value="<?= e($dateFrom) ?>">
            <input type="date" name="date_to" value="<?= e($dateTo) ?>">
            <button type="submit" class="erp-btn erp-btn-secondary">Filter</button>
        </form>
    </div>

    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Receipt #</th><th>Date</th><th>Student</th><th>Invoice / Fee</th><th>Method</th><th class="num">Amount</th><th>Action</th></tr></thead>
            <tbody>
            <?php if ($receipts): foreach ($receipts as $r): ?>
                <tr>
                    <td class="num" style="text-align:left; font-weight:700;"><a href="<?= site_url('fees/receipt/' . (int)$r['id']) ?>" style="color:var(--brand);text-decoration:none;"><?= e($r['receipt_no']) ?></a></td>
                    <td><?= e($r['payment_date']) ?></td>
                    <td><div class="erp-cell-primary"><?= e($r['fullname']) ?></div><span class="erp-cell-sub"><?= e($r['admission_no']) ?></span></td>
                    <td><div class="erp-cell-primary"><?= e($r['invoice_no']) ?></div><span class="erp-cell-sub"><?= e($r['fee_title']) ?></span></td>
                    <td><?= e($r['payment_method']) ?><?= !empty($r['transaction_ref']) ? '<span class="erp-cell-sub">' . e($r['transaction_ref']) . '</span>' : '' ?></td>
                    <td class="num"><strong>₹<?= number_format((float)$r['amount_paid'], 2) ?></strong></td>
                    <td><a href="<?= site_url('fees/receipt/' . (int)$r['id']) ?>" class="erp-btn erp-btn-info erp-btn-sm">Print View</a></td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="7"><div class="erp-empty-state"><strong>No payment receipts found</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
