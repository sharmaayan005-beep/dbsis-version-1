<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel erp-panel-flush">
    <div class="erp-toolbar">
        <form method="GET" action="<?= site_url('examination/exam-forms') ?>" class="erp-filter-bar">
            <select name="exam_id">
                <option value="0">All Examinations</option>
                <?php foreach ($exams as $ex): ?>
                    <option value="<?= (int)$ex['id'] ?>" <?= (int)$examFilter === (int)$ex['id'] ? 'selected' : '' ?>><?= e($ex['exam_name']) ?> (Sem <?= (int)$ex['semester'] ?>)</option>
                <?php endforeach; ?>
            </select>
            <select name="status">
                <option value="">All Status</option>
                <?php foreach (['Approved', 'Submitted', 'Rejected'] as $st): ?>
                    <option value="<?= $st ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= $st ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="erp-btn erp-btn-secondary">Filter</button>
        </form>
    </div>

    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead>
                <tr><th>Form #</th><th>Student</th><th>Examination</th><th class="num">Att %</th><th>Fees Cleared</th><th>Status</th><?php if ($canManage): ?><th>Review</th><?php endif; ?></tr>
            </thead>
            <tbody>
            <?php if ($forms): foreach ($forms as $f): ?>
                <tr>
                    <td class="num" style="text-align:left; font-weight:600;"><?= e($f['form_no']) ?></td>
                    <td>
                        <div class="erp-cell-primary"><?= e($f['fullname']) ?></div>
                        <span class="erp-cell-sub"><?= e($f['admission_no']) ?></span>
                    </td>
                    <td><?= e($f['exam_name']) ?> (<?= e($f['coursename']) ?> Sem <?= (int)$f['semester'] ?>)</td>
                    <td class="num"><?= $f['attendance_pct_snapshot'] !== null ? number_format((float)$f['attendance_pct_snapshot'], 1) . '%' : '—' ?></td>
                    <td><span class="erp-badge <?= !empty($f['fee_cleared_snapshot']) ? 'erp-badge-active' : 'erp-badge-inactive' ?>"><?= !empty($f['fee_cleared_snapshot']) ? 'Yes' : 'Dues Pending' ?></span></td>
                    <td><span class="erp-badge <?= $f['status'] === 'Approved' ? 'erp-badge-active' : ($f['status'] === 'Rejected' ? 'erp-badge-inactive' : 'erp-badge-pending') ?>"><?= e($f['status']) ?></span></td>
                    <?php if ($canManage): ?>
                        <td>
                            <form method="POST" action="<?= site_url('examination/exam-forms' . ($examFilter > 0 ? '?exam_id=' . (int)$examFilter : '')) ?>" style="display:flex; gap:6px; margin:0;">
                                <?= csrf_field() ?><input type="hidden" name="form_id" value="<?= (int)$f['id'] ?>">
                                <select name="new_status" style="padding:4px 6px;">
                                    <?php foreach (['Approved', 'Submitted', 'Rejected'] as $opt): ?>
                                        <option value="<?= $opt ?>" <?= $f['status'] === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="erp-btn erp-btn-secondary erp-btn-sm">Save</button>
                            </form>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="<?= $canManage ? 7 : 6 ?>"><div class="erp-empty-state"><strong>No exam forms submitted</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
