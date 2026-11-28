<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<?php if ($error): ?><div class="erp-alert erp-alert-error" style="margin-bottom:16px;"><?= e($error) ?></div><?php endif; ?>

<div class="erp-section-grid" style="margin-bottom:16px;">
    <?php if ($canManage): ?>
    <div class="erp-panel">
        <div class="erp-panel-header"><h2>Create Semester Fee Structure</h2></div>
        <form method="POST" action="<?= site_url('fees/structures') ?>" class="erp-form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <div class="erp-field">
                <label>Course *</label>
                <select name="course_id" required>
                    <option value="">-- Select Course --</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= (string)$form['course_id'] === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['coursename']) ?> (<?= (int)$c['total_semesters'] ?> Sems)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field"><label>Semester *</label><input type="number" name="semester" min="1" max="12" value="<?= (int)$form['semester'] ?>" required></div>
            <div class="erp-field"><label>Academic Year *</label><input type="text" name="academic_year" value="<?= e($form['academic_year']) ?>" required></div>
            <div class="erp-field"><label>Fee Title *</label><input type="text" name="fee_title" value="<?= e($form['fee_title']) ?>" required placeholder="e.g., Tuition Fee"></div>
            <div class="erp-field"><label>Amount (₹) *</label><input type="number" step="0.01" min="1" name="amount" value="<?= e($form['amount']) ?>" required></div>
            <div class="erp-field"><label>Due Date</label><input type="date" name="due_date" value="<?= e($form['due_date']) ?>"></div>
            <div class="erp-field"><label>Status</label><select name="status"><option value="Active">Active</option><option value="Inactive">Inactive</option></select></div>
            <div class="erp-field" style="align-self:end;"><button type="submit" class="erp-btn">Create Structure</button></div>
        </form>
    </div>

    <div class="erp-panel">
        <div class="erp-panel-header"><h2>Auto-Sync From Course Program Fees</h2></div>
        <form method="POST" action="<?= site_url('fees/structures') ?>" class="erp-form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="sync_from_courses">
            <div class="erp-field">
                <label>Target Course</label>
                <select name="sync_course_id">
                    <option value="0">All Active Courses</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= (int)$c['id'] ?>"><?= e($c['coursename']) ?> (₹<?= number_format((float)$c['fee'], 2) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field"><label>Academic Year *</label><input type="text" name="sync_academic_year" value="<?= e($form['academic_year']) ?>" required></div>
            <div class="erp-field"><label>Fee Title Prefix *</label><input type="text" name="sync_fee_title" value="Semester Fee" required></div>
            <div class="erp-field"><label>First Sem Due Date</label><input type="date" name="sync_due_date" value="<?= e($form['due_date']) ?>"></div>
            <div class="erp-field erp-field-full"><button type="submit" class="erp-btn erp-btn-secondary">Sync Missing Semester Structures</button></div>
        </form>
    </div>
    <?php endif; ?>
</div>

<div class="erp-panel erp-panel-flush" style="margin-bottom:16px;">
    <div class="erp-panel-header"><h2>Configured Fee Structures (<?= count($structures) ?>)</h2></div>
    <div class="erp-toolbar">
        <form method="GET" action="<?= site_url('fees/structures') ?>" class="erp-filter-bar">
            <select name="course_id">
                <option value="">All Courses</option>
                <?php foreach ($courses as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (string)$courseFilter === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['coursename']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="semester" style="min-width:130px;">
                <option value="">All Semesters</option>
                <?php for ($s = 1; $s <= 12; $s++): ?>
                    <option value="<?= $s ?>" <?= (string)$semesterFilter === (string)$s ? 'selected' : '' ?>>Semester <?= $s ?></option>
                <?php endfor; ?>
            </select>
            <select name="status">
                <option value="">All Status</option>
                <option value="Active" <?= $statusFilter === 'Active' ? 'selected' : '' ?>>Active</option>
                <option value="Inactive" <?= $statusFilter === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
            <button type="submit" class="erp-btn erp-btn-secondary">Filter</button>
        </form>
    </div>
    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Course</th><th>Sem / Year</th><th>Fee Title</th><th class="num">Amount</th><th class="num">Invoices</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($structures): foreach ($structures as $st): ?>
                <tr>
                    <td class="erp-cell-primary"><?= e($st['coursename']) ?></td>
                    <td>Sem <?= (int)$st['semester'] ?> · <?= e($st['academic_year']) ?></td>
                    <td><?= e($st['fee_title']) ?></td>
                    <td class="num"><strong>₹<?= number_format((float)$st['amount'], 2) ?></strong></td>
                    <td class="num"><?= (int)$st['invoice_count'] ?></td>
                    <td><span class="erp-badge <?= $st['status'] === 'Active' ? 'erp-badge-active' : 'erp-badge-inactive' ?>"><?= e($st['status']) ?></span></td>
                    <td>
                        <div class="erp-actions">
                            <?php if ($canManage && $st['status'] === 'Active'): ?>
                                <form method="POST" action="<?= site_url('fees/structures') ?>" style="margin:0;">
                                    <?= csrf_field() ?><input type="hidden" name="action" value="generate_invoices"><input type="hidden" name="fee_structure_id" value="<?= (int)$st['id'] ?>">
                                    <button type="submit" class="erp-btn erp-btn-sm">Generate Invoices</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($canManage): ?>
                                <a href="<?= site_url('fees/structure-edit/' . (int)$st['id']) ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Edit</a>
                                <form method="POST" action="<?= site_url('fees/structure-delete') ?>" data-confirm="Delete fee structure?" style="margin:0;">
                                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$st['id'] ?>">
                                    <button type="submit" class="erp-btn erp-btn-danger erp-btn-sm">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="7"><div class="erp-empty-state"><strong>No fee structures configured</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
