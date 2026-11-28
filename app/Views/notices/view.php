<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<article class="erp-panel erp-notice-sheet" style="max-width:820px; margin:0 auto; padding:28px;">
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:16px; padding-bottom:18px; border-bottom:2px solid var(--border-subtle); flex-wrap:wrap;">
        <div>
            <div style="font-size:12px; letter-spacing:.08em; text-transform:uppercase; color:var(--text-muted); font-weight:600;">DBSIS College ERP · Official Notice</div>
            <h2 style="margin:6px 0 0; font-size:21px;"><?= e($notice['title']) ?></h2>
        </div>
        <div style="text-align:right;">
            <div style="font-size:13px; font-weight:700;"><?= e($notice['notice_code'] ?? ('NTC-' . (int)$notice['id'])) ?></div>
            <div class="erp-panel-subtitle" style="font-size:12px; margin-top:4px;">Published: <?= e($notice['publish_date']) ?></div>
            <?php if (!empty($notice['expiry_date'])): ?><div class="erp-panel-subtitle" style="font-size:12px;">Valid Until: <?= e($notice['expiry_date']) ?></div><?php endif; ?>
        </div>
    </div>

    <div style="display:flex; flex-wrap:wrap; gap:8px; margin:14px 0 20px;">
        <span class="erp-badge erp-badge-role"><?= e($notice['category']) ?></span>
        <span class="erp-badge <?= $notice['priority'] === 'Urgent' ? 'erp-badge-inactive' : ($notice['priority'] === 'High' ? 'erp-badge-pending' : 'erp-badge-active') ?>">Priority: <?= e($notice['priority']) ?></span>
        <span class="erp-badge erp-badge-role">Audience: <?= e($notice['target_audience']) ?><?= !empty($notice['departmentname']) ? ' (' . e($notice['departmentname']) . ')' : '' ?></span>
        <?php if (!empty($notice['is_pinned'])): ?><span class="erp-badge erp-badge-active">Pinned</span><?php endif; ?>
    </div>

    <div style="font-size:15px; line-height:1.7; color:var(--text-primary); white-space:pre-wrap; padding:8px 0 24px; border-bottom:1px solid var(--border-subtle);"><?= e($notice['content']) ?></div>

    <div style="display:flex; justify-content:space-between; align-items:center; padding-top:16px; font-size:13px; color:var(--text-muted);">
        <span>Issued by: <strong style="color:var(--text-primary);"><?= e($notice['created_by_name'] ?? 'Administration') ?></strong></span>
        <span>Updated <?= e($notice['updated_at']) ?></span>
    </div>
</article>
<?= $this->endSection() ?>
