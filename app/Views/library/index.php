<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<section class="erp-stats" aria-label="Library metrics">
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Book Titles</span><span class="erp-stat-icon"><?= erpIcon('library', 15) ?></span></div><div class="erp-stat-number"><?= (int)($kpis['total_titles'] ?? 0) ?></div><div class="erp-stat-note"><?= (int)($kpis['total_copies'] ?? 0) ?> total copies</div></div>
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Available Copies</span><span class="erp-stat-icon"><?= erpIcon('book-open', 15) ?></span></div><div class="erp-stat-number"><?= (int)($kpis['available_copies'] ?? 0) ?></div><div class="erp-stat-note">Ready on shelves</div></div>
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Active Loans</span><span class="erp-stat-icon"><?= erpIcon('layers', 15) ?></span></div><div class="erp-stat-number"><?= (int)($issueKpis['issued_count'] ?? 0) ?></div><div class="erp-stat-note"><?= (int)($issueKpis['overdue_count'] ?? 0) ?> overdue</div></div>
</section>

<div class="erp-panel erp-panel-flush">
    <div class="erp-toolbar">
        <form method="GET" action="<?= site_url('library') ?>" class="erp-filter-bar">
            <div class="erp-search-input-wrap"><?= erpIcon('search', 15) ?><input type="text" name="q" placeholder="Accession #, ISBN, title, author..." value="<?= e($q) ?>"></div>
            <select name="category">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="availability">
                <option value="all" <?= $availability === 'all' ? 'selected' : '' ?>>Any Availability</option>
                <option value="available" <?= $availability === 'available' ? 'selected' : '' ?>>Available Only</option>
                <option value="out" <?= $availability === 'out' ? 'selected' : '' ?>>Out of Stock</option>
            </select>
            <select name="status">
                <option value="Active" <?= $statusFilter === 'Active' ? 'selected' : '' ?>>Active</option>
                <option value="Archived" <?= $statusFilter === 'Archived' ? 'selected' : '' ?>>Archived</option>
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All</option>
            </select>
            <button type="submit" class="erp-btn erp-btn-secondary">Filter</button>
        </form>
    </div>

    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Accession #</th><th>Book Title</th><th>Category / Shelf</th><th class="num">Available / Total</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($books): foreach ($books as $b): ?>
                <tr>
                    <td class="num" style="text-align:left; font-weight:700;"><?= e($b['accession_code']) ?><?= !empty($b['isbn']) ? '<span class="erp-cell-sub">ISBN: ' . e($b['isbn']) . '</span>' : '' ?></td>
                    <td><div class="erp-cell-primary"><?= e($b['title']) ?></div><span class="erp-cell-sub"><?= e($b['author']) ?><?= !empty($b['publisher']) ? ' · ' . e($b['publisher']) : '' ?></span></td>
                    <td><?= e($b['category']) ?><span class="erp-cell-sub">Shelf: <?= e($b['shelf_location'] ?: 'General') ?></span></td>
                    <td class="num"><strong><?= (int)$b['available_copies'] ?></strong> / <?= (int)$b['total_copies'] ?></td>
                    <td><span class="erp-badge <?= $b['status'] === 'Active' ? 'erp-badge-active' : 'erp-badge-inactive' ?>"><?= e($b['status']) ?></span></td>
                    <td>
                        <div class="erp-actions">
                            <?php if ($canManage && (int)$b['available_copies'] > 0 && $b['status'] === 'Active'): ?>
                                <a href="<?= site_url('library/issue?book_id=' . (int)$b['id']) ?>" class="erp-btn erp-btn-sm">Issue</a>
                            <?php endif; ?>
                            <?php if ($canManage): ?>
                                <a href="<?= site_url('library/book-form/' . (int)$b['id']) ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Edit</a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="6"><div class="erp-empty-state"><strong>No books matched your filter</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
