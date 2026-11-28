<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<section class="erp-stats" aria-label="Notice board summary">
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Active Notices</span></div><div class="erp-stat-number"><?= (int)($stats['active_count'] ?? 0) ?></div></div>
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Pinned</span></div><div class="erp-stat-number"><?= (int)($stats['pinned_count'] ?? 0) ?></div></div>
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Urgent Alerts</span></div><div class="erp-stat-number"><?= (int)($stats['urgent_count'] ?? 0) ?></div></div>
    <?php if ($canManage): ?><div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Drafts</span></div><div class="erp-stat-number"><?= (int)($stats['draft_count'] ?? 0) ?></div></div><?php endif; ?>
</section>

<div class="erp-panel erp-panel-flush">
    <div class="erp-toolbar">
        <form method="GET" action="<?= site_url('notices') ?>" class="erp-filter-bar">
            <div class="erp-search-input-wrap"><?= erpIcon('search', 15) ?><input type="text" name="q" placeholder="Search code, title, content..." value="<?= e($q) ?>"></div>
            <select name="category">
                <option value="">All Categories</option>
                <?php foreach (['General', 'Academic', 'Examination', 'Finance', 'Library', 'Event', 'Urgent'] as $cat): ?>
                    <option value="<?= $cat ?>" <?= $category === $cat ? 'selected' : '' ?>><?= $cat ?></option>
                <?php endforeach; ?>
            </select>
            <select name="audience">
                <option value="">All Audiences</option>
                <?php foreach (['All', 'Students', 'Faculty', 'Accountant', 'Department'] as $aud): ?>
                    <option value="<?= $aud ?>" <?= $audience === $aud ? 'selected' : '' ?>><?= $aud ?></option>
                <?php endforeach; ?>
            </select>
            <select name="scope">
                <option value="active" <?= $scope === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="expired" <?= $scope === 'expired' ? 'selected' : '' ?>>Expired</option>
                <?php if ($canManage): ?>
                    <option value="Draft" <?= $scope === 'Draft' ? 'selected' : '' ?>>Drafts</option>
                    <option value="Archived" <?= $scope === 'Archived' ? 'selected' : '' ?>>Archived</option>
                    <option value="all" <?= $scope === 'all' ? 'selected' : '' ?>>All</option>
                <?php endif; ?>
            </select>
            <button type="submit" class="erp-btn erp-btn-secondary">Filter</button>
        </form>
    </div>

    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Notice</th><th>Category / Audience</th><th>Priority</th><th>Published</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($notices): foreach ($notices as $n): ?>
                <tr>
                    <td>
                        <a href="<?= site_url('notices/view/' . (int)$n['id']) ?>" class="erp-cell-primary" style="color:var(--brand);text-decoration:none;"><?= e($n['title']) ?></a>
                        <span class="erp-cell-sub"><?= e($n['notice_code'] ?? ('NTC-' . $n['id'])) ?><?= !empty($n['is_pinned']) ? ' · Pinned' : '' ?></span>
                    </td>
                    <td><?= e($n['category']) ?><span class="erp-cell-sub">Audience: <?= e($n['target_audience']) ?><?= !empty($n['departmentname']) ? ' (' . e($n['departmentname']) . ')' : '' ?></span></td>
                    <td><span class="erp-badge <?= $n['priority'] === 'Urgent' ? 'erp-badge-inactive' : ($n['priority'] === 'High' ? 'erp-badge-pending' : 'erp-badge-active') ?>"><?= e($n['priority']) ?></span></td>
                    <td><?= e($n['publish_date']) ?></td>
                    <td>
                        <div class="erp-actions">
                            <a href="<?= site_url('notices/view/' . (int)$n['id']) ?>" class="erp-btn erp-btn-info erp-btn-sm">Read</a>
                            <?php if ($canManage): ?>
                                <a href="<?= site_url('notices/manage?id=' . (int)$n['id']) ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Edit</a>
                                <form method="POST" action="<?= site_url('notices/delete') ?>" data-confirm="Delete notice '<?= e($n['title']) ?>'?" style="margin:0;">
                                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                                    <button type="submit" class="erp-btn erp-btn-danger erp-btn-sm">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="5"><div class="erp-empty-state"><strong>No notices found</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
