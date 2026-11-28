<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel erp-panel-flush">
    <div class="erp-toolbar">
        <form method="GET" action="<?= site_url('fees/dues') ?>" class="erp-filter-bar">
            <div class="erp-search-input-wrap"><?= erpIcon('search', 15) ?><input type="text" name="q" placeholder="Invoice #, student, fee title..." value="<?= e($q) ?>"></div>
            <select name="course_id">
                <option value="0">All Courses</option>
                <?php foreach ($courses as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (int)$courseId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['coursename']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="semester" style="min-width:130px;">
                <option value="0">All Semesters</option>
                <?php for ($s = 1; $s <= 12; $s++): ?>
                    <option value="<?= $s ?>" <?= (int)$semester === $s ? 'selected' : '' ?>>Semester <?= $s ?></option>
                <?php endfor; ?>
            </select>
            <select name="status">
                <option value="open" <?= $statusFilter === 'open' ? 'selected' : '' ?>>Open Dues</option>
                <option value="overdue" <?= $statusFilter === 'overdue' ? 'selected' : '' ?>>Overdue Only</option>
                <option value="Paid" <?= $statusFilter === 'Paid' ? 'selected' : '' ?>>Paid</option>
                <option value="Waived" <?= $statusFilter === 'Waived' ? 'selected' : '' ?>>Waived</option>
                <option value="Cancelled" <?= $statusFilter === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Invoices</option>
            </select>
            <button type="submit" class="erp-btn erp-btn-secondary">Filter</button>
        </form>
    </div>

    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Invoice</th><th>Student</th><th>Fee / Sem</th><th class="num">Net</th><th class="num">Paid</th><th class="num">Due</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($invoices): foreach ($invoices as $inv): $bal = max(0.0, (float)$inv['net_amount'] - (float)$inv['paid_amount']); ?>
                <tr>
                    <td class="num" style="text-align:left;"><strong><?= e($inv['invoice_no']) ?></strong><span class="erp-cell-sub"><?= e($inv['due_date'] ?: 'No due date') ?></span></td>
                    <td><div class="erp-cell-primary"><?= e($inv['fullname']) ?></div><span class="erp-cell-sub"><?= e($inv['admission_no']) ?></span></td>
                    <td><div class="erp-cell-primary"><?= e($inv['fee_title']) ?></div><span class="erp-cell-sub"><?= e($inv['coursename']) ?> · Sem <?= (int)$inv['semester'] ?></span></td>
                    <td class="num">₹<?= number_format((float)$inv['net_amount'], 2) ?></td>
                    <td class="num">₹<?= number_format((float)$inv['paid_amount'], 2) ?></td>
                    <td class="num"><strong>₹<?= number_format($bal, 2) ?></strong></td>
                    <td><span class="erp-badge <?= $inv['status'] === 'Paid' ? 'erp-badge-active' : 'erp-badge-pending' ?>"><?= e($inv['status']) ?></span></td>
                    <td>
                        <div class="erp-actions">
                            <?php if ($canManage && in_array($inv['status'], ['Pending', 'Partial'], true) && $bal > 0): ?>
                                <a href="<?= site_url('fees/collect?fee_id=' . (int)$inv['id']) ?>" class="erp-btn erp-btn-sm">Collect</a>
                            <?php endif; ?>
                            <?php if ($canManage): ?>
                                <a href="<?= site_url('fees/invoice-edit/' . (int)$inv['id']) ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Adjust</a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="8"><div class="erp-empty-state"><strong>No invoices matched</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
