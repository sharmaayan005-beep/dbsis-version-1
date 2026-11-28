<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel erp-form-card" style="max-width:680px;">
    <div class="erp-panel-header">
        <h2>Edit Fee Structure</h2>
        <a href="<?= site_url('fees/structures') ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Back</a>
    </div>
    <?php if ($error): ?><div class="erp-alert erp-alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="POST" action="<?= site_url('fees/structure-edit/' . (int)$fs['id']) ?>" data-dirty-guard="true">
        <?= csrf_field() ?>
        <div class="erp-form-grid">
            <div class="erp-field"><label>Fee Title *</label><input type="text" name="fee_title" value="<?= e($fs['fee_title']) ?>" required></div>
            <div class="erp-field"><label>Amount (₹) *</label><input type="number" step="0.01" min="1" name="amount" value="<?= e($fs['amount']) ?>" required></div>
            <div class="erp-field"><label>Due Date</label><input type="date" name="due_date" value="<?= e($fs['due_date'] ?? '') ?>"></div>
            <div class="erp-field"><label>Status</label><select name="status"><option value="Active" <?= $fs['status'] === 'Active' ? 'selected' : '' ?>>Active</option><option value="Inactive" <?= $fs['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
        </div>
        <div class="erp-form-actions">
            <button type="submit" class="erp-btn">Save Fee Structure</button>
            <a href="<?= site_url('fees/structures') ?>" class="erp-btn erp-btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
