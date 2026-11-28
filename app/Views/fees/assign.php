<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel erp-form-card">
    <div class="erp-panel-header">
        <h2>Assign Custom Fee Invoice</h2>
        <a href="<?= site_url('fees/dues') ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Back</a>
    </div>
    <?php if ($error): ?><div class="erp-alert erp-alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="POST" action="<?= site_url('fees/assign') ?>" data-dirty-guard="true">
        <?= csrf_field() ?>
        <div class="erp-form-grid">
            <div class="erp-field">
                <label>Student *</label>
                <select name="student_id" required>
                    <option value="">-- Select Active Student --</option>
                    <?php foreach ($students as $st): ?>
                        <option value="<?= (int)$st['id'] ?>" <?= (string)$form['student_id'] === (string)$st['id'] ? 'selected' : '' ?>><?= e($st['fullname'] . ' (' . $st['admission_no'] . ' · ' . $st['coursename'] . ' Sem ' . (int)$st['current_semester'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field"><label>Academic Year *</label><input type="text" name="academic_year" value="<?= e($form['academic_year']) ?>" required></div>
            <div class="erp-field"><label>Fee Title *</label><input type="text" name="fee_title" value="<?= e($form['fee_title']) ?>" required placeholder="e.g., Hostel / Lab / Exam Fee"></div>
            <div class="erp-field"><label>Base Amount (₹) *</label><input type="number" step="0.01" min="1" name="base_amount" value="<?= e($form['base_amount']) ?>" required></div>
            <div class="erp-field"><label>Discount (₹)</label><input type="number" step="0.01" min="0" name="discount_amount" value="<?= e($form['discount_amount']) ?>"></div>
            <div class="erp-field"><label>Fine (₹)</label><input type="number" step="0.01" min="0" name="fine_amount" value="<?= e($form['fine_amount']) ?>"></div>
            <div class="erp-field"><label>Due Date</label><input type="date" name="due_date" value="<?= e($form['due_date']) ?>"></div>
            <div class="erp-field"><label>Remarks</label><input type="text" name="remarks" value="<?= e($form['remarks']) ?>"></div>
        </div>
        <div class="erp-form-actions">
            <button type="submit" class="erp-btn">Generate Invoice</button>
            <a href="<?= site_url('fees/dues') ?>" class="erp-btn erp-btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
