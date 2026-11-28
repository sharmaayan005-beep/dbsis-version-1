<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel" style="max-width:740px;">
    <div class="erp-panel-header">
        <h2>Process Book Return / Resolution</h2>
        <a href="<?= site_url('library/issues') ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Back to Ledger</a>
    </div>
    <?php if ($error): ?><div class="erp-alert erp-alert-error"><?= e($error) ?></div><?php endif; ?>
    <div class="erp-detail-grid" style="margin-bottom:16px;">
        <div class="erp-detail-item"><small>Book</small><strong><?= e($issue['accession_code'] . ' — ' . $issue['book_title']) ?></strong></div>
        <div class="erp-detail-item"><small>Issue / Due Date</small><strong><?= e($issue['issue_date']) ?> → <?= e($issue['due_date']) ?></strong></div>
        <div class="erp-detail-item"><small>Days Late</small><strong><?= $daysLate ?> day(s) (@ ₹5/day)</strong></div>
    </div>
    <form method="POST" action="<?= site_url('library/return/' . (int)$issue['id']) ?>" data-dirty-guard="true">
        <?= csrf_field() ?>
        <div class="erp-form-grid">
            <div class="erp-field">
                <label>Resolution *</label>
                <select name="resolution">
                    <option value="Returned" <?= $form['resolution'] === 'Returned' ? 'selected' : '' ?>>Returned to Shelf</option>
                    <option value="Lost" <?= $form['resolution'] === 'Lost' ? 'selected' : '' ?>>Mark Lost</option>
                </select>
            </div>
            <div class="erp-field"><label>Return Date *</label><input type="date" name="return_date" value="<?= e($form['return_date']) ?>" required></div>
            <div class="erp-field"><label>Fine Amount (₹)</label><input type="number" step="0.01" min="0" name="fine_amount" value="<?= e($form['fine_amount']) ?>"></div>
            <div class="erp-field" style="align-self:end;"><label style="display:flex; gap:8px; align-items:center;"><input type="checkbox" name="fine_paid" value="1" <?= $form['fine_paid'] === '1' ? 'checked' : '' ?>> Fine Collected</label></div>
            <div class="erp-field erp-field-full"><label>Remarks</label><input type="text" name="remarks" value="<?= e($form['remarks']) ?>"></div>
        </div>
        <div class="erp-form-actions">
            <button type="submit" class="erp-btn">Confirm Return</button>
            <a href="<?= site_url('library/issues') ?>" class="erp-btn erp-btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
