<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<?php if ($error): ?><div class="erp-alert erp-alert-error" style="margin-bottom:16px;"><?= e($error) ?></div><?php endif; ?>

<?php if ($existingAttempt):
    $savedAns = json_decode((string)$existingAttempt['answers_json'], true) ?: [];
?>
<div class="erp-panel" style="margin-bottom:16px;">
    <div class="erp-panel-header">
        <h2>Attempt Summary</h2>
        <span class="erp-badge <?= $existingAttempt['result_status'] === 'Pass' ? 'erp-badge-active' : 'erp-badge-inactive' ?>"><?= e($existingAttempt['result_status']) ?></span>
    </div>
    <div class="erp-detail-grid">
        <div class="erp-detail-item"><small>Score</small><strong><?= number_format((float)$existingAttempt['score'], 1) ?> / <?= number_format((float)$existingAttempt['max_score'], 1) ?></strong></div>
        <div class="erp-detail-item"><small>Percentage</small><strong><?= number_format((float)$existingAttempt['percentage'], 1) ?>%</strong></div>
        <div class="erp-detail-item"><small>Submitted At</small><strong><?= e($existingAttempt['submitted_at']) ?></strong></div>
    </div>
</div>

<div style="display:grid; gap:12px;">
<?php foreach ($questions as $idx => $q): $chosen = $savedAns[(int)$q['id']] ?? ''; $correct = strtoupper($q['correct_option']); ?>
    <div class="erp-panel">
        <div style="font-weight:600; margin-bottom:10px;">Q<?= $idx + 1 ?>. <?= e($q['question_text']) ?> <small style="color:var(--text-muted);">(<?= number_format((float)$q['marks'], 1) ?>m)</small></div>
        <?php foreach (['A' => $q['option_a'], 'B' => $q['option_b'], 'C' => $q['option_c'], 'D' => $q['option_d']] as $k => $v): ?>
            <div style="padding:6px 10px; border-radius:6px; margin-bottom:4px; <?= $k === $correct ? 'background:rgba(16,185,129,.12); font-weight:600;' : ($k === $chosen ? 'background:rgba(239,68,68,.12);' : '') ?>">
                <strong><?= $k ?>.</strong> <?= e($v) ?>
                <?= $k === $correct ? ' ✓ (Correct)' : ($k === $chosen ? ' ✗ (Your Answer)' : '') ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>
</div>

<?php else: ?>
<div class="erp-panel">
    <div class="erp-panel-header"><h2>MCQ Assessment — <?= count($questions) ?> Questions</h2><span>Total Marks: <?= number_format((float)$test['total_marks'], 1) ?></span></div>
    <form method="POST" action="<?= site_url('student/take-test/' . (int)$test['id']) ?>" data-dirty-guard="true">
        <?= csrf_field() ?>
        <input type="hidden" name="test_id" value="<?= (int)$test['id'] ?>">
        <?php foreach ($questions as $idx => $q): ?>
            <div style="padding:14px 0; border-bottom:1px solid var(--border-subtle);">
                <div style="font-weight:600; margin-bottom:8px;">Q<?= $idx + 1 ?>. <?= e($q['question_text']) ?> <small style="color:var(--text-muted);">(<?= number_format((float)$q['marks'], 1) ?> marks)</small></div>
                <?php foreach (['A' => $q['option_a'], 'B' => $q['option_b'], 'C' => $q['option_c'], 'D' => $q['option_d']] as $k => $v): ?>
                    <label style="display:flex; gap:8px; align-items:center; padding:4px 0; cursor:pointer;">
                        <input type="radio" name="answers[<?= (int)$q['id'] ?>]" value="<?= $k ?>">
                        <span><strong><?= $k ?>.</strong> <?= e($v) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
        <?php if ($questions): ?>
            <div class="erp-form-actions" style="margin-top:16px;"><button type="submit" class="erp-btn">Submit Test Answers</button></div>
        <?php else: ?>
            <div class="erp-empty-state"><strong>No questions configured yet</strong></div>
        <?php endif; ?>
    </form>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
