<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<?php if ($notices): ?>
    <div style="display:grid; gap:14px;">
        <?php foreach ($notices as $n): ?>
            <div class="erp-panel">
                <div class="erp-panel-header" style="flex-wrap:wrap; gap:8px;">
                    <div>
                        <h2><?= e($n['title']) ?></h2>
                        <p class="erp-panel-subtitle" style="margin:2px 0 0;"><?= e($n['notice_code']) ?> · Published <?= e($n['publish_date']) ?> by <?= e($n['created_by_name'] ?: 'Administration') ?></p>
                    </div>
                    <div style="display:flex; gap:6px; flex-wrap:wrap;">
                        <span class="erp-badge erp-badge-role"><?= e($n['category']) ?></span>
                        <?php if ($n['priority'] !== 'Normal'): ?><span class="erp-badge erp-badge-inactive"><?= e($n['priority']) ?></span><?php endif; ?>
                        <?php if ((int)$n['is_pinned'] === 1): ?><span class="erp-badge erp-badge-active">Pinned</span><?php endif; ?>
                    </div>
                </div>
                <p style="margin:0; white-space:pre-line; line-height:1.6; color:var(--text-primary);"><?= e($n['content']) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="erp-panel"><div class="erp-empty-state"><strong>No active notices for students right now</strong></div></div>
<?php endif; ?>
<?= $this->endSection() ?>
