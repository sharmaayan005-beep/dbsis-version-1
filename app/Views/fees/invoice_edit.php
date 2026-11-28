<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel erp-form-card" style="max-width:720px;">
    <div class="erp-panel-header">
        <h2>Adjust Invoice: <?= e($invoice['invoice_no']) ?></h2>
        <a href="<?= site_url('fees/dues') ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Back</a>
    </div>
    <?php if ($error): ?><div class="erp-alert erp-alert-error"><?= e($error) ?></div><?php endif; ?>
    <div class="erp-detail-grid" style="margin-bottom:16px;">
        <div class="erp-detail-item"><small>Base Amount</small><strong>₹<?= number_format((float)$invoice['base_amount'], 2) ?></strong></div>
        <div class="erp-detail-item"><small>Paid So Far</small><strong>₹<?= number_format((float)$invoice['paid_amount'], 2) ?></strong></div>
    </div>
    <form method="POST" action="<?= site_url('fees/invoice-edit/' . (int)$invoice['id']) ?>" data-dirty-guard="true">
        <?= csrf_field() ?>
        <div class="erp-form-grid">
            <div class="erp-field"><label>Discount (₹)</label><input type="number" step="0.01" min="0" name="discount_amount" value="<?= e($invoice['discount_amount']) ?>"></div>
            <div class="erp-field"><label>Fine (₹)</label><input type="number" step="0.01" min="0" name="fine_amount" value="<?= e($invoice['fine_amount']) ?>"></div>
            <div class="erp-field"><label>Due Date</label><input type="date" name="due_date" value="<?= e($invoice['due_date'] ?? '') ?>"></div>
            <div class="erp-field">
                <label>Status</label>
                <select name="status">
                    <?php foreach (['Pending', 'Partial', 'Paid', 'Waived', 'Cancelled'] as $st): ?>
                        <option value="<?= $st ?>" <?= $invoice['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field erp-field-full"><label>Remarks</label><input type="text" name="remarks" value="<?= e($invoice['remarks'] ?? '') ?>"></div>
        </div>
        <div class="erp-form-actions">
            <button type="submit" class="erp-btn">Update Invoice</button>
            <a href="<?= site_url('fees/dues') ?>" class="erp-btn erp-btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
