<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel erp-form-card" style="max-width:860px;">
    <?php if (!empty($error)): ?><div class="erp-alert erp-alert-error"><span><?= e($error) ?></span></div><?php endif; ?>
    <form method="POST" action="<?= $isEdit ? site_url('faculty/edit/' . (int)$form['id']) : site_url('faculty/registration') ?>" data-unsaved-guard>
        <?= csrf_field() ?>
        <div class="erp-form-grid">
            <div class="erp-form-field"><label for="f_name">Full Name <span class="erp-required">*</span></label><input id="f_name" type="text" name="fullname" value="<?= e($form['fullname'] ?? '') ?>" required></div>
            <div class="erp-form-field"><label for="f_email">Email <span class="erp-required">*</span></label><input id="f_email" type="email" name="email" value="<?= e($form['email'] ?? '') ?>" required></div>
        </div>
        <div class="erp-form-grid">
            <div class="erp-form-field"><label for="f_code">Employee Code</label><input id="f_code" type="text" name="employee_code" value="<?= e($form['employee_code'] ?? '') ?>" placeholder="Auto if blank"></div>
            <div class="erp-form-field"><label for="f_desig">Designation <span class="erp-required">*</span></label><input id="f_desig" type="text" name="designation" value="<?= e($form['designation'] ?? 'Assistant Professor') ?>" required></div>
        </div>
        <div class="erp-form-grid">
            <div class="erp-form-field">
                <label for="f_dept">Department <span class="erp-required">*</span></label>
                <select id="f_dept" name="departmentid" required>
                    <option value="">-- Select Department --</option>
                    <?php foreach ($departments as $d): ?>
                        <option value="<?= (int)$d['id'] ?>" <?= (string)($form['departmentid'] ?? '') === (string)$d['id'] ? 'selected' : '' ?>><?= e($d['departmentname']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-form-field">
                <label for="f_status">Status</label>
                <select id="f_status" name="status">
                    <option value="Active" <?= ($form['status'] ?? 'Active') === 'Active' ? 'selected' : '' ?>>Active</option>
                    <option value="Inactive" <?= ($form['status'] ?? 'Active') === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
        </div>
        <div class="erp-form-grid">
            <div class="erp-form-field"><label for="f_phone">Phone</label><input id="f_phone" type="text" name="phone" value="<?= e($form['phone'] ?? '') ?>"></div>
            <div class="erp-form-field"><label for="f_qual">Qualification</label><input id="f_qual" type="text" name="qualification" value="<?= e($form['qualification'] ?? '') ?>"></div>
        </div>
        <div class="erp-form-grid">
            <div class="erp-form-field"><label for="f_join">Joining Date</label><input id="f_join" type="date" name="joining_date" value="<?= e($form['joining_date'] ?? '') ?>"></div>
            <div class="erp-form-field">
                <label for="f_user">Linked ERP User Account</label>
                <select id="f_user" name="user_id">
                    <option value="">-- Optional --</option>
                    <?php foreach ($availableUsers as $u): ?>
                        <option value="<?= (int)$u['id'] ?>" <?= (string)($form['user_id'] ?? '') === (string)$u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?> (<?= e($u['email']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <?php if ($isEdit): ?>
        <div class="erp-form-field" style="margin-top:8px;">
            <label style="display:flex; gap:8px; align-items:center; cursor:pointer;">
                <input type="checkbox" name="is_hod" value="1" <?= $isCurrentHod ? 'checked' : '' ?>>
                <span>Appoint as Head of Department (HOD)</span>
            </label>
        </div>
        <?php endif; ?>

        <div class="erp-form-section">
            <h2 class="erp-form-section-title">Assigned Courses</h2>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:8px;">
                <?php foreach ($courses as $c): ?>
                    <label style="display:flex; gap:8px; align-items:center; padding:8px; border:1px solid var(--border); border-radius:6px; cursor:pointer;">
                        <input type="checkbox" name="courses[]" value="<?= (int)$c['id'] ?>" <?= in_array((int)$c['id'], $selectedCourses, true) ? 'checked' : '' ?>>
                        <span><?= e($c['coursename']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($isEdit && $subjectsList): ?>
        <div class="erp-form-section">
            <h2 class="erp-form-section-title">Assigned Subjects</h2>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:8px;">
                <?php foreach ($subjectsList as $sub): ?>
                    <label style="display:flex; gap:8px; align-items:center; padding:8px; border:1px solid var(--border); border-radius:6px; cursor:pointer;">
                        <input type="checkbox" name="subjects[]" value="<?= (int)$sub['id'] ?>" <?= (int)($sub['faculty_id'] ?? 0) === (int)$form['id'] ? 'checked' : '' ?>>
                        <span><strong><?= e($sub['subject_code']) ?></strong> · <?= e($sub['subject_name']) ?> (<?= e($sub['coursename']) ?> S<?= (int)$sub['semester'] ?>)</span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="erp-form-actions">
            <button type="submit" class="erp-btn"><?= $isEdit ? 'Save Faculty' : 'Register Faculty' ?></button>
            <a href="<?= site_url('faculty') ?>" class="erp-btn erp-btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
