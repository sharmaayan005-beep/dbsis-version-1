<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<section class="erp-stats" aria-label="Examination metrics">
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Total Exams</span><span class="erp-stat-icon"><?= erpIcon('award', 15) ?></span></div><div class="erp-stat-number"><?= (int)($summary['total_exams'] ?? 0) ?></div><div class="erp-stat-note">Configured assessments</div></div>
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Scheduled / Ongoing</span><span class="erp-stat-icon"><?= erpIcon('calendar', 15) ?></span></div><div class="erp-stat-number"><?= (int)($summary['active_exams'] ?? 0) ?></div><div class="erp-stat-note">Active windows</div></div>
    <div class="erp-stat-card"><div class="erp-stat-top"><span class="erp-stat-label">Published</span><span class="erp-stat-icon"><?= erpIcon('check', 15) ?></span></div><div class="erp-stat-number"><?= (int)($summary['published_exams'] ?? 0) ?></div><div class="erp-stat-note"><?= $totalResults ?> result rows graded</div></div>
</section>

<div class="erp-panel erp-panel-flush">
    <div class="erp-toolbar">
        <form method="GET" action="<?= site_url('examination') ?>" class="erp-filter-bar">
            <select name="course_id">
                <option value="">All Courses</option>
                <?php foreach ($courses as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (string)$courseFilter === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['coursename']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="semester" style="min-width:130px;">
                <option value="">All Semesters</option>
                <?php for ($s = 1; $s <= 12; $s++): ?>
                    <option value="<?= $s ?>" <?= (string)$semesterFilter === (string)$s ? 'selected' : '' ?>>Semester <?= $s ?></option>
                <?php endfor; ?>
            </select>
            <select name="exam_type">
                <option value="">All Types</option>
                <?php foreach (['Internal', 'Midterm', 'Final', 'Practical'] as $et): ?>
                    <option value="<?= $et ?>" <?= $typeFilter === $et ? 'selected' : '' ?>><?= $et ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status">
                <option value="">All Status</option>
                <?php foreach (['Scheduled', 'Ongoing', 'Completed', 'Published'] as $st): ?>
                    <option value="<?= $st ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= $st ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="erp-btn erp-btn-secondary">Filter</button>
        </form>
    </div>

    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Examination</th><th>Course / Sem</th><th>Dates</th><th class="num">Papers</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($exams): foreach ($exams as $ex): ?>
                <tr>
                    <td>
                        <a href="<?= site_url('examination/view/' . (int)$ex['id']) ?>" class="erp-cell-primary" style="color:var(--brand);text-decoration:none;"><?= e($ex['exam_name']) ?></a>
                        <span class="erp-cell-sub"><?= e($ex['exam_type']) ?> · <?= e($ex['academic_year']) ?></span>
                    </td>
                    <td><?= e($ex['coursename']) ?> · Sem <?= (int)$ex['semester'] ?></td>
                    <td><?= e($ex['start_date']) ?> to <?= e($ex['end_date']) ?></td>
                    <td class="num"><?= (int)$ex['scheduled_papers'] ?> (<?= (int)$ex['graded_entries'] ?> graded)</td>
                    <td><span class="erp-badge <?= $ex['status'] === 'Published' ? 'erp-badge-active' : 'erp-badge-role' ?>"><?= e($ex['status']) ?></span></td>
                    <td>
                        <div class="erp-actions">
                            <a href="<?= site_url('examination/view/' . (int)$ex['id']) ?>" class="erp-btn erp-btn-info erp-btn-sm">Schedule</a>
                            <?php if ($canManage): ?><a href="<?= site_url('examination/marks?exam_id=' . (int)$ex['id']) ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Marks</a><?php endif; ?>
                            <a href="<?= site_url('examination/results?exam_id=' . (int)$ex['id']) ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Results</a>
                            <?php if ($canManage): ?>
                                <a href="<?= site_url('examination/edit/' . (int)$ex['id']) ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Edit</a>
                                <form method="POST" action="<?= site_url('examination/delete') ?>" data-confirm="Delete examination '<?= e($ex['exam_name']) ?>'?" style="margin:0;">
                                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$ex['id'] ?>">
                                    <button type="submit" class="erp-btn erp-btn-danger erp-btn-sm">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="6"><div class="erp-empty-state"><strong>No examinations found</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
