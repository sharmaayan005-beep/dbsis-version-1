<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel erp-panel-flush">
    <div class="erp-panel-header"><h2>Available Online MCQ Tests (<?= count($tests) ?>)</h2></div>
    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Test &amp; Subject</th><th class="num">Questions</th><th class="num">Duration</th><th class="num">Total / Pass</th><th>Your Attempt</th><th>Action</th></tr></thead>
            <tbody>
            <?php if ($tests): foreach ($tests as $t): $done = !empty($t['attempt_id']); $qCount = (int)$t['q_count']; ?>
                <tr>
                    <td><span class="erp-cell-primary"><?= e($t['title']) ?></span><span class="erp-cell-sub"><?= e($t['subject_code'] ? ($t['subject_code'] . ' · ' . $t['subject_name']) : 'General Assessment') ?></span></td>
                    <td class="num"><?= $qCount ?></td>
                    <td class="num"><?= (int)$t['duration_minutes'] ?> min</td>
                    <td class="num"><?= number_format((float)$t['total_marks'], 1) ?> / <?= number_format((float)$t['pass_marks'], 1) ?></td>
                    <td>
                        <?php if ($done): ?>
                            <span class="erp-badge <?= $t['result_status'] === 'Pass' ? 'erp-badge-active' : 'erp-badge-inactive' ?>"><?= e($t['result_status']) ?> · <?= number_format((float)$t['score'], 1) ?>/<?= number_format((float)$t['max_score'], 1) ?> (<?= number_format((float)$t['percentage'], 1) ?>%)</span>
                        <?php else: ?>
                            <span class="erp-badge erp-badge-role">Pending</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($done): ?>
                            <a href="<?= site_url('student/take-test/' . (int)$t['id']) ?>" class="erp-btn erp-btn-secondary erp-btn-sm">View Review</a>
                        <?php elseif ($qCount > 0 && $t['status'] === 'Published'): ?>
                            <a href="<?= site_url('student/take-test/' . (int)$t['id']) ?>" class="erp-btn erp-btn-sm">Start Test</a>
                        <?php else: ?>
                            <span class="erp-cell-sub">Not Ready</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="6"><div class="erp-empty-state"><strong>No online tests available yet for Semester <?= (int)$sem ?></strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
