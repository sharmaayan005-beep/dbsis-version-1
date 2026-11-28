<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<?php if ($semSummary): ?>
<div class="erp-panel erp-panel-flush" style="margin-bottom:16px;">
    <div class="erp-panel-header"><h2>Semester Performance Summary</h2></div>
    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Semester</th><th class="num">Papers</th><th class="num">Passed</th><th class="num">Total Marks</th><th class="num">%</th><th class="num">SGPA</th></tr></thead>
            <tbody>
            <?php foreach ($semSummary as $semNum => $st):
                $pct = $st['max'] > 0 ? round(($st['marks'] / $st['max']) * 100, 1) : 0.0;
                $sgpa = $st['cred'] > 0 ? round($st['wgp'] / $st['cred'], 2) : null;
            ?>
                <tr>
                    <td><strong>Semester <?= (int)$semNum ?></strong></td>
                    <td class="num"><?= $st['papers'] ?></td>
                    <td class="num"><?= $st['passed'] ?></td>
                    <td class="num"><?= number_format($st['marks'], 1) ?> / <?= number_format($st['max'], 1) ?></td>
                    <td class="num"><?= number_format($pct, 1) ?>%</td>
                    <td class="num"><strong><?= $sgpa !== null ? number_format($sgpa, 2) : '—' ?></strong></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<div class="erp-panel erp-panel-flush">
    <div class="erp-panel-header"><h2>Detailed Subject Marks (<?= count($results) ?>)</h2></div>
    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Examination</th><th>Subject</th><th class="num">Sem</th><th class="num">Marks</th><th>Grade</th><th>Result</th></tr></thead>
            <tbody>
            <?php if ($results): foreach ($results as $r): ?>
                <tr>
                    <td class="erp-cell-primary"><?= e($r['exam_name']) ?></td>
                    <td><?= e($r['subject_code'] . ' — ' . $r['subject_name']) ?></td>
                    <td class="num">Sem <?= (int)$r['semester'] ?></td>
                    <td class="num"><?= $r['is_absent'] ? 'AB' : number_format((float)$r['marks_obtained'], 1) ?> / <?= number_format((float)$r['max_marks'], 0) ?></td>
                    <td><strong><?= e($r['grade']) ?></strong></td>
                    <td><span class="erp-badge <?= $r['result_status'] === 'Pass' ? 'erp-badge-active' : 'erp-badge-inactive' ?>"><?= e($r['result_status']) ?></span></td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="6"><div class="erp-empty-state"><strong>No examination results published yet</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
