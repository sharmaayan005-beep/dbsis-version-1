<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel" style="margin-bottom:16px;padding:14px 18px;">
    <form method="GET" action="<?= site_url('timetable') ?>" class="erp-filter-bar">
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
        <select name="faculty_id">
            <option value="">All Faculty</option>
            <?php foreach ($facultyList as $f): ?>
                <option value="<?= (int)$f['id'] ?>" <?= (string)$facultyFilter === (string)$f['id'] ? 'selected' : '' ?>><?= e($f['fullname']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="day_of_week">
            <option value="">All Days</option>
            <?php foreach ($days as $d): ?>
                <option value="<?= e($d) ?>" <?= $dayFilter === $d ? 'selected' : '' ?>><?= e($d) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="erp-btn erp-btn-secondary">Filter</button>
    </form>
</div>

<div class="erp-section-grid">
<?php foreach ($displayDays as $d): ?>
    <div class="erp-panel erp-panel-flush">
        <div class="erp-panel-header">
            <h2><?= e($d) ?></h2>
            <span class="erp-badge erp-badge-role"><?= count($byDay[$d]) ?> slots</span>
        </div>
        <div class="erp-table-wrap">
            <table class="erp-table">
                <thead><tr><th>Time</th><th>Subject</th><th>Course / Room</th><?php if ($canManage): ?><th>Actions</th><?php endif; ?></tr></thead>
                <tbody>
                <?php if ($byDay[$d]): foreach ($byDay[$d] as $sl): ?>
                    <tr>
                        <td class="num" style="text-align:left; white-space:nowrap;">
                            <?= e(substr($sl['start_time'], 0, 5)) ?>–<?= e(substr($sl['end_time'], 0, 5)) ?>
                        </td>
                        <td>
                            <div class="erp-cell-primary"><?= e($sl['subject_code']) ?> · <?= e($sl['subject_name']) ?></div>
                            <span class="erp-cell-sub"><?= e($sl['faculty_name'] ?? 'TBA') ?></span>
                        </td>
                        <td>
                            <div class="erp-cell-primary"><?= e($sl['coursename']) ?> · Sem <?= (int)$sl['semester'] ?></div>
                            <span class="erp-cell-sub">Room: <?= e($sl['room_no'] ?: 'TBA') ?> · <?= e($sl['status']) ?></span>
                        </td>
                        <?php if ($canManage): ?>
                            <td>
                                <div class="erp-actions">
                                    <a href="<?= site_url('timetable/edit/' . (int)$sl['id']) ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Edit</a>
                                    <form method="POST" action="<?= site_url('timetable/delete') ?>" data-confirm="Delete this class slot?" style="margin:0;">
                                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$sl['id'] ?>">
                                        <button type="submit" class="erp-btn erp-btn-danger erp-btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="<?= $canManage ? 4 : 3 ?>"><div class="erp-empty-state"><strong>No classes scheduled</strong></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endforeach; ?>
</div>
<?= $this->endSection() ?>
