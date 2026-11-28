<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<div class="erp-panel">
    <div class="erp-panel-header">
        <h2><?= $isEdit ? 'Edit Student Record' : 'New Student Admission' ?></h2>
        <a href="<?= $isEdit ? site_url('students/profile/' . (int)$form['id']) : site_url('students') ?>" class="erp-btn erp-btn-secondary erp-btn-sm">Back</a>
    </div>
    <?php if ($error): ?><div class="erp-alert erp-alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="POST" action="<?= $isEdit ? site_url('students/edit/' . (int)$form['id']) : site_url('students/add') ?>" data-dirty-guard="true">
        <?= csrf_field() ?>
        <div class="erp-form-grid">
            <div class="erp-field">
                <label>Admission Number <?= $isEdit ? '*' : '(Optional — auto-generated if blank)' ?></label>
                <input type="text" name="admission_no" value="<?= e($form['admission_no']) ?>" <?= $isEdit ? 'required' : '' ?> placeholder="e.g., DBSIS-2026-0001">
            </div>
            <div class="erp-field">
                <label>Roll Number</label>
                <input type="text" name="roll_no" value="<?= e($form['roll_no'] ?? '') ?>" placeholder="e.g., BCA2026-01">
            </div>
            <div class="erp-field">
                <label>Full Name *</label>
                <input type="text" name="fullname" value="<?= e($form['fullname']) ?>" required>
            </div>
            <div class="erp-field">
                <label>Email Address *</label>
                <input type="email" name="email" value="<?= e($form['email']) ?>" required>
            </div>
            <div class="erp-field">
                <label>Phone</label>
                <input type="text" name="phone" value="<?= e($form['phone'] ?? '') ?>">
            </div>
            <div class="erp-field">
                <label>Gender</label>
                <select name="gender">
                    <option value="">-- Select --</option>
                    <?php foreach (['Male', 'Female', 'Other'] as $g): ?>
                        <option value="<?= e($g) ?>" <?= ($form['gender'] ?? '') === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field">
                <label>Date of Birth</label>
                <input type="date" name="dob" value="<?= e($form['dob'] ?? '') ?>">
            </div>
            <div class="erp-field">
                <label>Admission Date *</label>
                <input type="date" name="admission_date" value="<?= e($form['admission_date']) ?>" required>
            </div>
            <div class="erp-field">
                <label>Department *</label>
                <select name="department_id" required>
                    <option value="">-- Select Department --</option>
                    <?php foreach ($departments as $d): ?>
                        <option value="<?= (int)$d['id'] ?>" <?= (string)$form['department_id'] === (string)$d['id'] ? 'selected' : '' ?>><?= e($d['departmentname']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field">
                <label>Course *</label>
                <select name="course_id" required>
                    <option value="">-- Select Course --</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= (string)$form['course_id'] === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['coursename']) ?> (<?= (int)$c['total_semesters'] ?> Sems)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field">
                <label>Current Semester *</label>
                <input type="number" name="current_semester" min="1" max="12" value="<?= (int)$form['current_semester'] ?>" required>
            </div>
            <div class="erp-field">
                <label>Enrollment Status</label>
                <select name="status">
                    <?php foreach (['Active', 'Inactive', 'Graduated', 'Suspended'] as $st): ?>
                        <option value="<?= e($st) ?>" <?= $form['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="erp-field">
                <label>Guardian Name</label>
                <input type="text" name="guardian_name" value="<?= e($form['guardian_name'] ?? '') ?>">
            </div>
            <div class="erp-field">
                <label>Guardian Phone</label>
                <input type="text" name="guardian_phone" value="<?= e($form['guardian_phone'] ?? '') ?>">
            </div>
            <div class="erp-field erp-field-full">
                <label>Address</label>
                <textarea name="address" rows="2"><?= e($form['address'] ?? '') ?></textarea>
            </div>
            <div class="erp-field erp-field-full" style="border-top:1px solid var(--border-subtle); padding-top:14px;">
                <label>Student Portal Self-Service Access</label>
                <div style="display:flex; gap:18px; align-items:center; flex-wrap:wrap; margin-top:6px;">
                    <label style="display:inline-flex; align-items:center; gap:8px; margin:0; font-weight:500;">
                        <input type="checkbox" name="portal_enabled" value="1" <?= !empty($form['portal_enabled']) ? 'checked' : '' ?>>
                        Allow student to sign in at Student Portal
                    </label>
                    <input type="password" name="portal_password" placeholder="<?= !empty($form['portal_password']) ? 'Leave blank to keep existing password' : 'Set portal password (min 6 chars)' ?>" style="max-width:300px;">
                </div>
            </div>
        </div>
        <div class="erp-form-actions">
            <button type="submit" class="erp-btn"><?= $isEdit ? 'Save Changes' : 'Admit Student' ?></button>
            <a href="<?= site_url('students') ?>" class="erp-btn erp-btn-secondary">Cancel</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
