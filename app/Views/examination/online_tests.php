<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<?php if ($error): ?><div class="erp-alert erp-alert-error" style="margin-bottom:16px;"><?= e($error) ?></div><?php endif; ?>

<div class="erp-section-grid">
    <div class="erp-panel erp-panel-flush">
        <div class="erp-panel-header"><h2>Published &amp; Draft Online Tests (<?= count($tests) ?>)</h2></div>
        <div class="erp-table-wrap">
            <table class="erp-table">
                <thead><tr><th>Title</th><th>Course / Sem</th><th class="num">Qs / Marks</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                <?php if ($tests): foreach ($tests as $t): ?>
                    <tr>
                        <td>
                            <a href="<?= site_url('examination/online-tests?id=' . (int)$t['id']) ?>" class="erp-cell-primary" style="color:var(--brand);text-decoration:none;"><?= e($t['title']) ?></a>
                            <span class="erp-cell-sub"><?= e($t['subject_code'] ?: 'General') ?> · <?= (int)$t['duration_minutes'] ?> mins</span>
                        </td>
                        <td><?= e($t['coursename']) ?> · Sem <?= (int)$t['semester'] ?></td>
                        <td class="num"><?= (int)$t['q_count'] ?> Qs / <?= number_format((float)$t['total_marks'], 1) ?>m (<?= (int)$t['attempt_count'] ?> att)</td>
                        <td><span class="erp-badge <?= $t['status'] === 'Published' ? 'erp-badge-active' : 'erp-badge-pending' ?>"><?= e($t['status']) ?></span></td>
                        <td><a href="<?= site_url('examination/online-tests?id=' . (int)$t['id']) ?>" class="erp-btn erp-btn-info erp-btn-sm">Manage</a></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="5"><div class="erp-empty-state"><strong>No online tests created yet</strong></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($canManage): ?>
    <div class="erp-panel">
        <div class="erp-panel-header"><h2>Create Online MCQ Test</h2></div>
        <form method="POST" action="<?= site_url('examination/online-tests') ?>" class="erp-form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_test">
            <div class="erp-field erp-field-full"><label>Test Title *</label><input type="text" name="title" required placeholder="e.g., Data Structures Quiz 1"></div>
            <div class="erp-field">
                <label>Course *</label>
                <select name="course_id" required>
                    <option value="">-- Select Course --</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= (int)$c['id'] ?>"><?= e($c['coursename']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field"><label>Semester *</label><input type="number" name="semester" min="1" max="12" value="1" required></div>
            <div class="erp-field">
                <label>Subject (Optional)</label>
                <select name="subject_id">
                    <option value="">-- Any --</option>
                    <?php foreach ($subjects as $s): ?>
                        <option value="<?= (int)$s['id'] ?>"><?= e($s['subject_code'] . ' — ' . $s['subject_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field"><label>Duration (Mins) *</label><input type="number" name="duration_minutes" min="5" max="240" value="30" required></div>
            <div class="erp-field"><label>Pass Marks</label><input type="number" step="0.5" min="0" name="pass_marks" value="0"></div>
            <div class="erp-field">
                <label>Status</label>
                <select name="status">
                    <option value="Published">Published</option>
                    <option value="Draft">Draft</option>
                    <option value="Closed">Closed</option>
                </select>
            </div>
            <div class="erp-field erp-field-full"><label>Description</label><input type="text" name="description"></div>
            <div class="erp-field erp-field-full"><button type="submit" class="erp-btn">Create Online Test</button></div>
        </form>
    </div>
    <?php endif; ?>
</div>

<?php if ($activeTest): ?>
<div class="erp-panel" style="margin-top:16px;">
    <div class="erp-panel-header" style="flex-wrap:wrap; gap:10px;">
        <div>
            <h2>Questions for: <?= e($activeTest['title']) ?></h2>
            <p class="erp-panel-subtitle" style="margin:2px 0 0;">Total Marks: <?= number_format((float)$activeTest['total_marks'], 1) ?> · Attempts: <?= count($attempts) ?></p>
        </div>
        <?php if ($canManage): ?>
        <form method="POST" action="<?= site_url('examination/online-tests?id=' . (int)$activeTest['id']) ?>" style="display:flex; gap:8px; margin:0;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle_status">
            <input type="hidden" name="test_id" value="<?= (int)$activeTest['id'] ?>">
            <select name="status">
                <?php foreach (['Draft', 'Published', 'Closed'] as $st): ?>
                    <option value="<?= $st ?>" <?= $activeTest['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="erp-btn erp-btn-secondary erp-btn-sm">Update Status</button>
        </form>
        <?php endif; ?>
    </div>

    <?php if ($canManage): ?>
    <form method="POST" action="<?= site_url('examination/online-tests?id=' . (int)$activeTest['id']) ?>" class="erp-form-grid" style="margin-bottom:18px; padding-bottom:16px; border-bottom:1px solid var(--border-subtle);">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_question">
        <input type="hidden" name="test_id" value="<?= (int)$activeTest['id'] ?>">
        <div class="erp-field erp-field-full"><label>Question Text *</label><input type="text" name="question_text" required></div>
        <div class="erp-field"><label>Option A *</label><input type="text" name="option_a" required></div>
        <div class="erp-field"><label>Option B *</label><input type="text" name="option_b" required></div>
        <div class="erp-field"><label>Option C *</label><input type="text" name="option_c" required></div>
        <div class="erp-field"><label>Option D *</label><input type="text" name="option_d" required></div>
        <div class="erp-field">
            <label>Correct Option *</label>
            <select name="correct_option"><option value="A">A</option><option value="B">B</option><option value="C">C</option><option value="D">D</option></select>
        </div>
        <div class="erp-field"><label>Marks *</label><input type="number" step="0.5" min="0.5" name="marks" value="1" required></div>
        <div class="erp-field" style="align-self:end;"><button type="submit" class="erp-btn">Add Question</button></div>
    </form>
    <?php endif; ?>

    <div class="erp-table-wrap">
        <table class="erp-table">
            <thead><tr><th>#</th><th>Question</th><th>Options</th><th>Ans</th><th class="num">Marks</th><?php if ($canManage): ?><th>Action</th><?php endif; ?></tr></thead>
            <tbody>
            <?php if ($questions): foreach ($questions as $q): ?>
                <tr>
                    <td>Q<?= (int)$q['sort_order'] ?></td>
                    <td class="erp-cell-primary"><?= e($q['question_text']) ?></td>
                    <td>A: <?= e($q['option_a']) ?> | B: <?= e($q['option_b']) ?> | C: <?= e($q['option_c']) ?> | D: <?= e($q['option_d']) ?></td>
                    <td><span class="erp-badge erp-badge-active"><?= e($q['correct_option']) ?></span></td>
                    <td class="num"><?= number_format((float)$q['marks'], 1) ?></td>
                    <?php if ($canManage): ?>
                        <td>
                            <form method="POST" action="<?= site_url('examination/online-tests?id=' . (int)$activeTest['id']) ?>" style="margin:0;">
                                <?= csrf_field() ?><input type="hidden" name="action" value="delete_question"><input type="hidden" name="test_id" value="<?= (int)$activeTest['id'] ?>"><input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>">
                                <button type="submit" class="erp-btn erp-btn-danger erp-btn-sm">Remove</button>
                            </form>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="6"><div class="erp-empty-state"><strong>No questions added yet</strong></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>
