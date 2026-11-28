<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<?php if ($error): ?><div class="erp-alert erp-alert-error" style="margin-bottom:16px;"><?= e($error) ?></div><?php endif; ?>

<?php if (!$openInvoices): ?>
<div class="erp-panel">
    <div class="erp-empty-state">
        <strong>All fee invoices are settled!</strong>
        <p>You have no pending or partial fee balances right now.</p>
        <a href="<?= site_url('student/fees') ?>" class="erp-btn">View Receipts</a>
    </div>
</div>
<?php else:
    $rem = max(0.0, round((float)$selectedInvoice['net_amount'] - (float)$selectedInvoice['paid_amount'], 2));
?>
<div class="erp-panel" style="max-width:740px;">
    <div class="erp-panel-header"><h2>Online Self-Service Fee Payment</h2></div>
    <form method="GET" action="<?= site_url('student/pay-fee') ?>" style="margin-bottom:16px;">
        <div class="erp-field">
            <label>Select Open Invoice</label>
            <select name="fee_id" onchange="this.form.submit()">
                <?php foreach ($openInvoices as $inv): $b = max(0.0, (float)$inv['net_amount'] - (float)$inv['paid_amount']); ?>
                    <option value="<?= (int)$inv['id'] ?>" <?= (int)$selectedInvoice['id'] === (int)$inv['id'] ? 'selected' : '' ?>>
                        <?= e($inv['invoice_no'] . ' · ' . $inv['fee_title'] . ' — Balance ₹' . number_format($b, 2)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>

    <div class="erp-detail-grid" style="margin-bottom:16px;">
        <div class="erp-detail-item"><small>Fee Title</small><strong><?= e($selectedInvoice['fee_title']) ?> (Sem <?= (int)$selectedInvoice['semester'] ?>)</strong></div>
        <div class="erp-detail-item"><small>Remaining Balance</small><strong style="color:var(--brand);">₹<?= number_format($rem, 2) ?></strong></div>
    </div>

    <form method="POST" action="<?= site_url('student/pay-fee') ?>" data-dirty-guard="true">
        <?= csrf_field() ?>
        <input type="hidden" name="student_fee_id" value="<?= (int)$selectedInvoice['id'] ?>">
        <div class="erp-form-grid">
            <div class="erp-field"><label>Amount to Pay (₹) *</label><input type="number" step="0.01" min="0.01" max="<?= number_format($rem, 2, '.', '') ?>" name="amount_paid" value="<?= number_format($rem, 2, '.', '') ?>" required></div>
            <div class="erp-field">
                <label>Payment Method *</label>
                <select name="payment_method" required>
                    <option value="UPI">UPI</option>
                    <option value="Card">Debit / Credit Card</option>
                    <option value="Bank Transfer">Net Banking / Bank Transfer</option>
                </select>
            </div>
            <div class="erp-field"><label>Transaction Reference (Optional)</label><input type="text" name="transaction_ref" placeholder="Auto-generated if left blank"></div>
            <div class="erp-field"><label>Notes</label><input type="text" name="notes" placeholder="Optional payment note"></div>
        </div>
        <div class="erp-form-actions"><button type="submit" class="erp-btn erp-btn-success">Confirm Online Payment</button></div>
    </form>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
