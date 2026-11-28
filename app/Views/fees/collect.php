<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<?php if ($error): ?><div class="erp-alert erp-alert-error" style="margin-bottom:16px;"><?= e($error) ?></div><?php endif; ?>

<div class="erp-section-grid" style="margin-bottom:16px;">
    <div class="erp-panel">
        <div class="erp-panel-header"><h2>Select Existing Open Invoice</h2></div>
        <form method="GET" action="<?= site_url('fees/collect') ?>" class="erp-form-grid">
            <div class="erp-field erp-field-full">
                <label>Open Invoice</label>
                <select name="fee_id" onchange="this.form.submit()">
                    <option value="">-- Choose an Open Invoice --</option>
                    <?php foreach ($openInvoices as $inv): $rem = max(0.0, (float)$inv['net_amount'] - (float)$inv['paid_amount']); ?>
                        <option value="<?= (int)$inv['id'] ?>" <?= ($selectedInvoice && (int)$selectedInvoice['id'] === (int)$inv['id']) ? 'selected' : '' ?>>
                            <?= e($inv['invoice_no'] . ' · ' . $inv['fullname'] . ' (' . $inv['fee_title'] . ' — ₹' . number_format($rem, 2) . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>

    <div class="erp-panel">
        <div class="erp-panel-header"><h2>Quick Generate From Fee Structure</h2></div>
        <form method="POST" action="<?= site_url('fees/collect') ?>" class="erp-form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="quick_invoice">
            <div class="erp-field">
                <label>Active Student *</label>
                <select name="quick_student_id" required>
                    <option value="">-- Select Student --</option>
                    <?php foreach ($activeStudents as $st): ?>
                        <option value="<?= (int)$st['id'] ?>"><?= e($st['fullname'] . ' (' . $st['admission_no'] . ' · ' . $st['coursename'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field">
                <label>Fee Structure *</label>
                <select name="quick_structure_id" required>
                    <option value="">-- Select Structure --</option>
                    <?php foreach ($activeStructures as $fs): ?>
                        <option value="<?= (int)$fs['id'] ?>"><?= e('Sem ' . (int)$fs['semester'] . ' · ' . $fs['fee_title'] . ' (₹' . number_format((float)$fs['amount'], 2) . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field erp-field-full"><button type="submit" class="erp-btn erp-btn-secondary">Generate &amp; Load Invoice</button></div>
        </form>
    </div>
</div>

<?php if ($selectedInvoice):
    $remaining = max(0.0, round((float)$selectedInvoice['net_amount'] - (float)$selectedInvoice['paid_amount'], 2));
?>
<div class="erp-section-grid">
    <div class="erp-panel">
        <div class="erp-panel-header"><h2>Collect Payment — <?= e($selectedInvoice['invoice_no']) ?></h2></div>
        <div class="erp-detail-grid" style="margin-bottom:16px;">
            <div class="erp-detail-item"><small>Student</small><strong><?= e($selectedInvoice['fullname'] . ' (' . $selectedInvoice['admission_no'] . ')') ?></strong></div>
            <div class="erp-detail-item"><small>Fee Title</small><strong><?= e($selectedInvoice['fee_title']) ?></strong></div>
            <div class="erp-detail-item"><small>Net / Paid</small><strong>₹<?= number_format((float)$selectedInvoice['net_amount'], 2) ?> / ₹<?= number_format((float)$selectedInvoice['paid_amount'], 2) ?></strong></div>
            <div class="erp-detail-item"><small>Remaining Balance</small><strong style="color:var(--brand);">₹<?= number_format($remaining, 2) ?></strong></div>
        </div>
        <form method="POST" action="<?= site_url('fees/collect') ?>" data-dirty-guard="true">
            <?= csrf_field() ?>
            <input type="hidden" name="student_fee_id" value="<?= (int)$selectedInvoice['id'] ?>">
            <div class="erp-form-grid">
                <div class="erp-field"><label>Amount Paid (₹) *</label><input type="number" step="0.01" min="0.01" max="<?= number_format($remaining, 2, '.', '') ?>" name="amount_paid" value="<?= number_format($remaining, 2, '.', '') ?>" required></div>
                <div class="erp-field">
                    <label>Payment Method *</label>
                    <select name="payment_method" required>
                        <?php foreach (['Cash', 'UPI', 'Card', 'Bank Transfer', 'Cheque'] as $m): ?>
                            <option value="<?= e($m) ?>"><?= e($m) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="erp-field"><label>Payment Date *</label><input type="date" name="payment_date" value="<?= date('Y-m-d') ?>" required></div>
                <div class="erp-field"><label>Transaction Reference</label><input type="text" name="transaction_ref" placeholder="UPI / UTR / Cheque #"></div>
                <div class="erp-field erp-field-full"><label>Notes</label><input type="text" name="notes"></div>
            </div>
            <div class="erp-form-actions"><button type="submit" class="erp-btn">Record Payment &amp; Print Receipt</button></div>
        </form>
    </div>

    <div class="erp-panel erp-panel-flush">
        <div class="erp-panel-header"><h2>Payment History For This Invoice</h2></div>
        <div class="erp-table-wrap">
            <table class="erp-table">
                <thead><tr><th>Receipt</th><th>Date</th><th>Method</th><th class="num">Amount</th></tr></thead>
                <tbody>
                <?php if ($paymentHistory): foreach ($paymentHistory as $ph): ?>
                    <tr>
                        <td><a href="<?= site_url('fees/receipt/' . (int)$ph['id']) ?>" style="color:var(--brand);text-decoration:none;"><?= e($ph['receipt_no']) ?></a></td>
                        <td><?= e($ph['payment_date']) ?></td>
                        <td><?= e($ph['payment_method']) ?></td>
                        <td class="num">₹<?= number_format((float)$ph['amount_paid'], 2) ?></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="4"><div class="erp-empty-state"><strong>No payments recorded yet</strong></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
