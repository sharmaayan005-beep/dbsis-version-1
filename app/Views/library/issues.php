<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<section class="erp-stats" aria-label="Circulation summary">
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Active Issues</span></div><div class="erp-stat-number"><?= (int)($kpi['active_issues'] ?? 0) ?></div></div>
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Overdue</span></div><div class="erp-stat-number"><?= (int)($kpi['overdue_issues'] ?? 0) ?></div></div>
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Returned</span></div><div class="erp-stat-number"><?= (int)($kpi['returned_count'] ?? 0) ?></div></div>
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Total Fines</span></div><div class="erp-stat-number">₹<?= number_format((float)($kpi['total_fines'] ?? 0), 2) ?></div></div>
</section>

<div class="erp-panel erp-panel-flush">
    <div class="erp-toolbar">
        <form method="GET" action="<?= site_url('library/issues') ?>" class="erp-filter-bar">
            <div class="erp-search-input-wrap"><?= erpIcon('search', 15) ?><input type="text" name="q" placeholder="Issue #, book, borrower..." value="<?= e($q) ?>"></div>
            <select name="status">
                <option value="issued" <?= $statusFilter === 'issued' ? 'selected' : '' ?>>Currently Issued</option>
                <option value="overdue" <?= $statusFilter === 'overdue' ? 'selected' : '' ?>>Overdue Only</option>
                <option value="Returned" <?= $statusFilter === 'Returned' ? 'selected' : '' ?>>Returned</option>
                <option value="Lost" <?= $statusFilter === 'Lost' ? 'selected' : '' ?>>Lost</option>
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All Loans</option>
            </select>
            <select name="borrower_type">
                <option value="all" <?= $borrowerFilter === 'all' ? 'selected' : '' ?>>All Borrowers</option>
                <option value="Student" <?= $borrowerFilter === 'Student' ? 'selected' : '' ?>>Students</option>
                <option value="Faculty" <?= $borrowerFilter === 'Faculty' ? 'selected' : '' ?>>Faculty</option>
            </select>
            <button type="submit" class="erp-btn erp-btn-secondary">Filter</button>
        </form>
    </div>

    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Issue #</th><th>Book</th><th>Borrower</th><th>Issue / Due</th><th class="num">Fine</th><th>Status</th><?php if ($canManage): ?><th>Action</th><?php endif; ?></tr></thead>
            <tbody>
            <?php if ($issues): foreach ($issues as $i):
                $bName = $i['borrower_type'] === 'Faculty' ? ($i['faculty_name'] ?? 'Faculty') : ($i['student_name'] ?? 'Student');
                $bCode = $i['borrower_type'] === 'Faculty' ? ($i['employee_code'] ?? '') : ($i['admission_no'] ?? '');
                $isLate = $i['status'] === 'Issued' && $i['due_date'] < date('Y-m-d');
            ?>
                <tr>
                    <td class="num" style="text-align:left; font-weight:700;"><?= e($i['issue_no']) ?></td>
                    <td><div class="erp-cell-primary"><?= e($i['book_title']) ?></div><span class="erp-cell-sub"><?= e($i['accession_code']) ?></span></td>
                    <td><div class="erp-cell-primary"><?= e($bName) ?></div><span class="erp-cell-sub"><?= e($i['borrower_type']) ?> · <?= e($bCode) ?></span></td>
                    <td><?= e($i['issue_date']) ?> → <strong style="<?= $isLate ? 'color:#dc2626;' : '' ?>"><?= e($i['due_date']) ?></strong></td>
                    <td class="num">₹<?= number_format((float)$i['fine_amount'], 2) ?></td>
                    <td><span class="erp-badge <?= $i['status'] === 'Returned' ? 'erp-badge-active' : ($isLate ? 'erp-badge-inactive' : 'erp-badge-pending') ?>"><?= $isLate ? 'Overdue' : e($i['status']) ?></span></td>
                    <?php if ($canManage): ?>
                        <td>
                            <?php if ($i['status'] === 'Issued'): ?>
                                <a href="<?= site_url('library/return/' . (int)$i['id']) ?>" class="erp-btn erp-btn-sm">Check In</a>
                            <?php else: ?>
                                <span class="erp-cell-sub"><?= e($i['return_date'] ?: 'Closed') ?></span>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="<?= $canManage ? 7 : 6 ?>"><div class="erp-empty-state"><strong>No circulation records found</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
