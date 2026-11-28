<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel" style="margin-bottom:16px; padding:12px 18px;">
    <div style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
        <a href="<?= site_url('student/timetable') ?>" class="erp-btn <?= $dayFilter === '' ? '' : 'erp-btn-secondary' ?> erp-btn-sm">Full Week</a>
        <?php foreach ($days as $d): ?>
            <a href="<?= site_url('student/timetable?day_of_week=' . urlencode($d)) ?>" class="erp-btn <?= $dayFilter === $d ? '' : 'erp-btn-secondary' ?> erp-btn-sm"><?= $d ?></a>
        <?php endforeach; ?>
    </div>
</div>

<div class="erp-section-grid">
<?php foreach ($displayDays as $d): ?>
    <div class="erp-panel erp-panel-flush">
        <div class="erp-panel-header"><h2><?= e($d) ?></h2><span class="erp-badge erp-badge-role"><?= count($byDay[$d]) ?> class(es)</span></div>
        <div class="erp-table-wrap">
            <table class="erp-table">
                <thead><tr><th>Time</th><th>Subject &amp; Faculty</th><th>Room</th></tr></thead>
                <tbody>
                <?php if ($byDay[$d]): foreach ($byDay[$d] as $slot): ?>
                    <tr>
                        <td class="num" style="text-align:left;"><?= e(substr($slot['start_time'], 0, 5)) ?> – <?= e(substr($slot['end_time'], 0, 5)) ?></td>
                        <td><span class="erp-cell-primary"><?= e($slot['subject_code']) ?> · <?= e($slot['subject_name']) ?></span><span class="erp-cell-sub"><?= e($slot['faculty_name'] ?? 'Faculty TBA') ?></span></td>
                        <td><?= e($slot['room_no'] ?: '—') ?></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="3"><div class="erp-empty-state"><strong>No lectures on <?= e($d) ?></strong></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endforeach; ?>
</div>
<?= $this->endSection() ?>
