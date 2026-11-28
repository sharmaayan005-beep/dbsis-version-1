<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel erp-form-card">
    <div class="erp-panel-header">
        <h2><?= $isEdit ? 'Edit Book Details' : 'Add New Book' ?></h2>
        <a href="<?= site_url('library') ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Back to Catalog</a>
    </div>
    <?php if ($error): ?><div class="erp-alert erp-alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="POST" action="<?= $isEdit ? site_url('library/book-form/' . (int)$id) : site_url('library/book-form') ?>" data-dirty-guard="true">
        <?= csrf_field() ?>
        <div class="erp-form-grid">
            <div class="erp-field"><label>Accession Code *</label><input type="text" name="accession_code" value="<?= e($book['accession_code']) ?>" required></div>
            <div class="erp-field"><label>ISBN</label><input type="text" name="isbn" value="<?= e($book['isbn'] ?? '') ?>"></div>
            <div class="erp-field erp-field-full"><label>Book Title *</label><input type="text" name="title" value="<?= e($book['title']) ?>" required></div>
            <div class="erp-field"><label>Author *</label><input type="text" name="author" value="<?= e($book['author']) ?>" required></div>
            <div class="erp-field"><label>Publisher</label><input type="text" name="publisher" value="<?= e($book['publisher'] ?? '') ?>"></div>
            <div class="erp-field"><label>Category *</label><input type="text" name="category" value="<?= e($book['category']) ?>" required></div>
            <div class="erp-field"><label>Shelf Location</label><input type="text" name="shelf_location" value="<?= e($book['shelf_location'] ?? '') ?>"></div>
            <div class="erp-field"><label>Total Copies * <?= $isEdit ? "(Issued: $issuedCount)" : '' ?></label><input type="number" name="total_copies" min="<?= max(1, $issuedCount) ?>" max="5000" value="<?= (int)$book['total_copies'] ?>" required></div>
            <div class="erp-field"><label>Status</label><select name="status"><option value="Active" <?= $book['status'] === 'Active' ? 'selected' : '' ?>>Active</option><option value="Archived" <?= $book['status'] === 'Archived' ? 'selected' : '' ?>>Archived</option></select></div>
        </div>
        <div class="erp-form-actions">
            <button type="submit" class="erp-btn"><?= $isEdit ? 'Save Book' : 'Add Book' ?></button>
            <a href="<?= site_url('library') ?>" class="erp-btn erp-btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
