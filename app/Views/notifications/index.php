<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel erp-panel-flush">
    <div class="erp-panel-header" style="flex-wrap:wrap; gap:10px;">
        <h2>Visible Notifications (<?= (int)$totalRows ?> · <?= (int)$unreadCount ?> unread)</h2>
        <?php if ($unreadCount > 0): ?>
        <form method="POST" action="<?= site_url('notifications') ?>" style="margin:0;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="mark_all">
            <button type="submit" class="erp-btn erp-btn-sm">Mark All Read</button>
        </form>
        <?php endif; ?>
    </div>
    <div class="erp-toolbar">
        <form method="GET" action="<?= site_url('notifications') ?>" class="erp-filter-bar">
            <select name="category">
                <option value="">All Categories</option>
                <?php foreach (['Notice', 'Library', 'Fees', 'Academic', 'System'] as $c): ?>
                    <option value="<?= $c ?>" <?= $category === $c ? 'selected' : '' ?>><?= $c ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status">
                <option value="all" <?= $readFilter === 'all' ? 'selected' : '' ?>>All</option>
                <option value="unread" <?= $readFilter === 'unread' ? 'selected' : '' ?>>Unread Only</option>
                <option value="read" <?= $readFilter === 'read' ? 'selected' : '' ?>>Read</option>
            </select>
            <button type="submit" class="erp-btn erp-btn-secondary">Filter</button>
        </form>
    </div>
    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Notification</th><th>Category</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php if ($notifications): foreach ($notifications as $n): ?>
                <tr>
                    <td>
                        <span class="erp-cell-primary"><?= e($n['title']) ?></span>
                        <span class="erp-cell-sub"><?= e($n['message']) ?> · <?= e($n['created_at']) ?></span>
                    </td>
                    <td><span class="erp-badge erp-badge-muted"><?= e($n['category']) ?></span></td>
                    <td><span class="erp-badge <?= (int)$n['is_read'] ? 'erp-badge-muted' : 'erp-badge-active' ?>"><?= (int)$n['is_read'] ? 'Read' : 'Unread' ?></span></td>
                    <td>
                        <?php if (!(int)$n['is_read']): ?>
                        <form method="POST" action="<?= site_url('notifications') ?>" style="margin:0;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="mark_one">
                            <input type="hidden" name="notification_id" value="<?= (int)$n['id'] ?>">
                            <button type="submit" class="erp-btn erp-btn-secondary erp-btn-sm">Mark Read</button>
                        </form>
                        <?php else: ?>
                            <span class="erp-muted">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="4"><div class="erp-empty-state"><strong>No notifications found</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
