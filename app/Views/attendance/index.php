<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<section class="erp-stats" aria-label="Attendance summary">
    <div class="erp-stat-card">
        <div class="erp-stat-top"><span class="erp-stat-label">Total Sessions</span><span class="erp-stat-icon"><?= erpIcon('clipboard-check', 15) ?></span></div>
        <div class="erp-stat-number"><?= $totalSessions ?></div>
        <div class="erp-stat-note"><?= $todaySessions ?> marked today</div>
    </div>
    <div class="erp-stat-card">
        <div class="erp-stat-top"><span class="erp-stat-label">Overall Attendance Rate</span><span class="erp-stat-icon"><?= erpIcon('activity', 15) ?></span></div>
        <div class="erp-stat-number"><?= $avgAtt ?>%</div>
        <div class="erp-stat-note">Present + Late across all sessions</div>
    </div>
</section>

<div class="erp-panel erp-panel-flush">
    <div class="erp-toolbar">
        <form method="GET" action="<?= site_url('attendance') ?>" class="erp-filter-bar">
            <input type="date" name="date_from" value="<?= e($dateFrom) ?>" aria-label="From date">
            <input type="date" name="date_to" value="<?= e($dateTo) ?>" aria-label="To date">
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
            <select name="subject_id">
                <option value="">All Subjects</option>
                <?php foreach ($subjects as $sub): ?>
                    <option value="<?= (int)$sub['id'] ?>" <?= (string)$subjectFilter === (string)$sub['id'] ? 'selected' : '' ?>><?= e($sub['subject_code']) ?> · <?= e($sub['subject_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="erp-btn erp-btn-secondary">Filter</button>
        </form>
    </div>

    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead>
                <tr><th>Date</th><th>Subject</th><th>Course &amp; Sem</th><th>Faculty</th><th class="num">Present / Total</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php if ($sessions): foreach ($sessions as $s): ?>
                <tr>
                    <td class="num" style="text-align:left; font-weight:600;"><?= e($s['attendance_date']) ?></td>
                    <td>
                        <div class="erp-cell-primary"><?= e($s['subject_code']) ?> · <?= e($s['subject_name']) ?></div>
                        <?php if (!empty($s['topic'])): ?><span class="erp-cell-sub"><?= e($s['topic']) ?></span><?php endif; ?>
                    </td>
                    <td><?= e($s['coursename']) ?> · Sem <?= (int)$s['semester'] ?></td>
                    <td><?= e($s['faculty_name'] ?? '—') ?></td>
                    <td class="num"><strong><?= (int)$s['present_count'] ?></strong> / <?= (int)$s['total_marked'] ?></td>
                    <td>
                        <div class="erp-actions">
                            <a href="<?= site_url('attendance/view/' . (int)$s['id']) ?>" class="erp-btn erp-btn-info erp-btn-sm">Sheet</a>
                            <?php if ($canManage): ?>
                                <a href="<?= site_url('attendance/mark?session_id=' . (int)$s['id']) ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Edit</a>
                                <form method="POST" action="<?= site_url('attendance/delete') ?>" data-confirm="Delete attendance session?" style="margin:0;">
                                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                    <button type="submit" class="erp-btn erp-btn-danger erp-btn-sm">Delete</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="6"><div class="erp-empty-state"><strong>No attendance sessions recorded</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
