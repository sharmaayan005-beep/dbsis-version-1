<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel erp-panel-flush">
    <div class="erp-toolbar no-print">
        <form method="GET" action="<?= site_url('attendance/report') ?>" class="erp-filter-bar">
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
            <input type="date" name="date_from" value="<?= e($dateFrom) ?>">
            <input type="date" name="date_to" value="<?= e($dateTo) ?>">
            <button type="submit" class="erp-btn erp-btn-secondary">Generate</button>
        </form>
    </div>

    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>Admission No</th><th>Student</th><th>Course / Sem</th><th class="num">Attended</th><th class="num">Absent</th><th class="num">Total</th><th class="num">Attendance %</th><th>Standing</th></tr></thead>
            <tbody>
            <?php if ($rows): foreach ($rows as $r):
                $tot = (int)$r['total_classes'];
                $att = (int)$r['attended_classes'];
                $pct = $tot > 0 ? round(($att / $tot) * 100, 1) : 0.0;
            ?>
                <tr>
                    <td class="num" style="text-align:left;"><?= e($r['admission_no']) ?></td>
                    <td class="erp-cell-primary"><a href="<?= site_url('students/profile/' . (int)$r['id']) ?>" style="color:var(--brand);text-decoration:none;"><?= e($r['fullname']) ?></a></td>
                    <td><?= e($r['coursename']) ?> · Sem <?= (int)$r['current_semester'] ?></td>
                    <td class="num"><?= $att ?></td>
                    <td class="num"><?= (int)$r['absent_classes'] ?></td>
                    <td class="num"><?= $tot ?></td>
                    <td class="num"><strong><?= $pct ?>%</strong></td>
                    <td><span class="erp-badge <?= $pct >= 75.0 ? 'erp-badge-active' : 'erp-badge-inactive' ?>"><?= $pct >= 75.0 ? 'Eligible' : 'Low (< 75%)' ?></span></td>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="8"><div class="erp-empty-state"><strong>No attendance records found</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
