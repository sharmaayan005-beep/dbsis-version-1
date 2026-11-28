<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel" style="max-width:760px;">
    <div class="erp-panel-header">
        <h2>Check Out Library Book</h2>
        <a href="<?= site_url('library/issues') ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Circulation Ledger</a>
    </div>
    <?php if ($error): ?><div class="erp-alert erp-alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="POST" action="<?= site_url('library/issue') ?>" data-dirty-guard="true">
        <?= csrf_field() ?>
        <div class="erp-form-grid">
            <div class="erp-field erp-field-full">
                <label>Available Book *</label>
                <select name="book_id" required>
                    <option value="">-- Select Book --</option>
                    <?php foreach ($books as $b): ?>
                        <option value="<?= (int)$b['id'] ?>" <?= (string)$form['book_id'] === (string)$b['id'] ? 'selected' : '' ?>><?= e($b['accession_code'] . ' — ' . $b['title'] . ' (' . (int)$b['available_copies'] . ' avail)') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field">
                <label>Borrower Type *</label>
                <select name="borrower_type">
                    <option value="Student" <?= $form['borrower_type'] === 'Student' ? 'selected' : '' ?>>Student</option>
                    <option value="Faculty" <?= $form['borrower_type'] === 'Faculty' ? 'selected' : '' ?>>Faculty</option>
                </select>
            </div>
            <div class="erp-field">
                <label>Student Borrower</label>
                <select name="student_id">
                    <option value="">-- Select Student --</option>
                    <?php foreach ($students as $st): ?>
                        <option value="<?= (int)$st['id'] ?>" <?= (string)$form['student_id'] === (string)$st['id'] ? 'selected' : '' ?>><?= e($st['fullname'] . ' (' . $st['admission_no'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field">
                <label>Faculty Borrower</label>
                <select name="faculty_id">
                    <option value="">-- Select Faculty --</option>
                    <?php foreach ($facultyList as $f): ?>
                        <option value="<?= (int)$f['id'] ?>" <?= (string)$form['faculty_id'] === (string)$f['id'] ? 'selected' : '' ?>><?= e($f['fullname'] . ' (' . ($f['employee_code'] ?? '#' . $f['id']) . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field"><label>Issue Date *</label><input type="date" name="issue_date" value="<?= e($form['issue_date']) ?>" required></div>
            <div class="erp-field"><label>Due Date *</label><input type="date" name="due_date" value="<?= e($form['due_date']) ?>" required></div>
            <div class="erp-field erp-field-full"><label>Remarks</label><input type="text" name="remarks" value="<?= e($form['remarks']) ?>"></div>
        </div>
        <div class="erp-form-actions">
            <button type="submit" class="erp-btn">Issue Book</button>
            <a href="<?= site_url('library/issues') ?>" class="erp-btn erp-btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
