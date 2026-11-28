<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<section class="erp-stats" aria-label="Subject statistics">
    <div class="erp-stat-card">
        <div class="erp-stat-top"><span class="erp-stat-label">Total Subjects</span><span class="erp-stat-icon"><?= erpIcon('book-open', 15) ?></span></div>
        <div class="erp-stat-number"><?= (int)($summary['total_subjects'] ?? 0) ?></div>
        <div class="erp-stat-note"><?= (int)($summary['active_subjects'] ?? 0) ?> active</div>
    </div>
    <div class="erp-stat-card">
        <div class="erp-stat-top"><span class="erp-stat-label">Theory Papers</span><span class="erp-stat-icon"><?= erpIcon('layers', 15) ?></span></div>
        <div class="erp-stat-number"><?= (int)($summary['theory_subjects'] ?? 0) ?></div>
        <div class="erp-stat-note"><?= (int)($summary['other_subjects'] ?? 0) ?> practical / elective</div>
    </div>
</section>

<div class="erp-panel erp-panel-flush">
    <div class="erp-toolbar">
        <form method="GET" action="<?= site_url('subjects') ?>" class="erp-filter-bar">
            <div class="erp-search-input-wrap"><?= erpIcon('search', 15) ?><input type="text" name="search" placeholder="Code, subject name, course..." value="<?= e($search) ?>"></div>
            <select name="course_id">
                <option value="">All Courses</option>
                <?php foreach ($courses as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (string)$courseFilter === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['coursename']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="semester">
                <option value="">All Semesters</option>
                <?php for ($s = 1; $s <= 10; $s++): ?>
                    <option value="<?= $s ?>" <?= (string)$semesterFilter === (string)$s ? 'selected' : '' ?>>Semester <?= $s ?></option>
                <?php endfor; ?>
            </select>
            <select name="faculty_id">
                <option value="">All Faculty</option>
                <?php foreach ($facultyList as $f): ?>
                    <option value="<?= (int)$f['id'] ?>" <?= (string)$facultyFilter === (string)$f['id'] ? 'selected' : '' ?>><?= e($f['fullname']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status">
                <option value="">All Status</option>
                <option value="Active" <?= $statusFilter === 'Active' ? 'selected' : '' ?>>Active</option>
                <option value="Inactive" <?= $statusFilter === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
            <button type="submit" class="erp-btn erp-btn-secondary">Filter</button>
        </form>
    </div>

    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead>
                <tr>
                    <th>Code</th><th>Subject</th><th>Course &amp; Sem</th><th class="num">Credits</th><th>Faculty</th><th>Status</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($subjects): foreach ($subjects as $s): ?>
                <tr>
                    <td class="num" style="text-align:left; font-weight:700;"><?= e($s['subject_code']) ?></td>
                    <td>
                        <div class="erp-cell-primary"><?= e($s['subject_name']) ?></div>
                        <span class="erp-cell-sub"><?= e($s['subject_type']) ?> · Max <?= (int)$s['max_marks'] ?> / Pass <?= (int)$s['pass_marks'] ?></span>
                    </td>
                    <td>
                        <div class="erp-cell-primary"><?= e($s['coursename']) ?></div>
                        <span class="erp-cell-sub">Semester <?= (int)$s['semester'] ?></span>
                    </td>
                    <td class="num"><?= number_format((float)$s['credits'], 1) ?></td>
                    <td>
                        <?php if ($canManage): ?>
                            <form method="POST" action="<?= site_url('subjects') ?>" style="display:flex; gap:4px; align-items:center; margin:0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="assign_faculty">
                                <input type="hidden" name="subject_id" value="<?= (int)$s['id'] ?>">
                                <select name="faculty_id" aria-label="Assign faculty" onchange="this.form.submit()" style="min-width:140px; padding:4px 6px;">
                                    <option value="">— Unassigned —</option>
                                    <?php foreach ($activeFaculty as $af): ?>
                                        <option value="<?= (int)$af['id'] ?>" <?= (int)($s['faculty_id'] ?? 0) === (int)$af['id'] ? 'selected' : '' ?>><?= e($af['fullname']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        <?php else: ?>
                            <?= e($s['faculty_name'] ?? '—') ?>
                        <?php endif; ?>
                    </td>
                    <td><span class="erp-badge <?= $s['status'] === 'Active' ? 'erp-badge-active' : 'erp-badge-inactive' ?>"><?= e($s['status']) ?></span></td>
                    <td>
                        <div class="erp-actions">
                            <?php if ($canManage): ?>
                                <a href="<?= site_url('subjects/edit/' . (int)$s['id']) ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Edit</a>
                                <form method="POST" action="<?= site_url('subjects/delete') ?>" data-confirm="Delete subject '<?= e($s['subject_name']) ?>'?" style="margin:0;">
                                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                    <button type="submit" class="erp-btn erp-btn-danger erp-btn-sm">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="7"><div class="erp-empty-state"><strong>No subjects configured</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
