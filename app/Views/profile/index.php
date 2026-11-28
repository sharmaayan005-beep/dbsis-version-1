<?= $this->extend('layouts/erp_shell') ?>

<?= $this->section('content') ?>
<?php
$displayName = match ($accountType) {
    'admin' => (string)($admin['fullname'] ?? 'Administrator'),
    'user' => (string)($user['name'] ?? 'Staff User'),
    'student' => (string)($student['fullname'] ?? 'Student'),
};
$displayEmail = match ($accountType) {
    'admin' => (string)($admin['email'] ?? ''),
    'user' => (string)($user['email'] ?? ''),
    'student' => (string)($student['email'] ?? ''),
};
$accountBadge = match ($accountType) {
    'admin' => 'Super Administrator',
    'user' => (string)($user['role_name'] ?? 'Staff User'),
    'student' => 'Student · ' . (string)($student['admission_no'] ?? ''),
};
?>

<div class="erp-panel" style="margin-bottom:16px;">
    <div class="erp-panel-header" style="flex-wrap:wrap; gap:12px;">
        <div style="display:flex; align-items:center; gap:12px;">
            <span class="erp-avatar" style="width:42px; height:42px; font-size:16px;" aria-hidden="true"><?= e(strtoupper(substr($displayName, 0, 1))) ?></span>
            <div>
                <h2 style="margin:0;"><?= e($displayName) ?></h2>
                <p class="erp-panel-subtitle" style="margin:2px 0 0;"><?= e($displayEmail) ?></p>
            </div>
        </div>
        <span class="erp-badge erp-badge-role"><?= e($accountBadge) ?></span>
    </div>

    <?php if ($accountType === 'user' && !empty($faculty)): ?>
        <div class="erp-detail-grid">
            <div class="erp-detail-item"><small>Employee Code</small><strong><?= e($faculty['employee_code'] ?: '—') ?></strong></div>
            <div class="erp-detail-item"><small>Department</small><strong><?= e($faculty['departmentname'] ?: '—') ?></strong></div>
            <div class="erp-detail-item"><small>Designation</small><strong><?= e($faculty['designation'] ?: '—') ?></strong></div>
            <div class="erp-detail-item"><small>Joining Date</small><strong><?= e($faculty['joining_date'] ?: '—') ?></strong></div>
        </div>
    <?php elseif ($accountType === 'student' && !empty($student)): ?>
        <div class="erp-detail-grid">
            <div class="erp-detail-item"><small>Admission Number</small><strong><?= e($student['admission_no'] ?? '—') ?></strong></div>
            <div class="erp-detail-item"><small>Roll Number</small><strong><?= e(($student['roll_no'] ?? '') !== '' ? $student['roll_no'] : '—') ?></strong></div>
            <div class="erp-detail-item"><small>Department</small><strong><?= e($student['departmentname'] ?? '—') ?></strong></div>
            <div class="erp-detail-item"><small>Course &amp; Semester</small><strong><?= e($student['coursename'] ?? '—') ?> · Sem <?= (int)($student['current_semester'] ?? 1) ?></strong></div>
        </div>
    <?php endif; ?>
</div>

<div class="erp-section-grid">
    <div class="erp-panel">
        <div class="erp-panel-header">
            <h2>Personal Details</h2>
        </div>

        <?php if (!empty($profileError)): ?>
            <div class="erp-alert erp-alert-error" role="alert"><?= erpIcon('alert-circle', 16) ?><span><?= e($profileError) ?></span></div>
        <?php endif; ?>

        <form method="POST" action="<?= site_url('profile') ?>" class="erp-form" data-unsaved-guard>
            <?= csrf_field() ?>

            <?php if ($accountType === 'admin'): ?>
                <div class="erp-form-field">
                    <label for="p_fullname">Full Name <span class="erp-required">*</span></label>
                    <input id="p_fullname" type="text" name="fullname" value="<?= e($form['fullname'] ?? '') ?>" required>
                </div>
                <div class="erp-form-field">
                    <label for="p_email">Email Address <span class="erp-required">*</span></label>
                    <input id="p_email" type="email" name="email" value="<?= e($form['email'] ?? '') ?>" required>
                </div>

            <?php elseif ($accountType === 'user'): ?>
                <div class="erp-form-grid">
                    <div class="erp-form-field">
                        <label for="p_name">Full Name <span class="erp-required">*</span></label>
                        <input id="p_name" type="text" name="name" value="<?= e($form['name'] ?? '') ?>" required>
                    </div>
                    <div class="erp-form-field">
                        <label for="p_email">Email Address <span class="erp-required">*</span></label>
                        <input id="p_email" type="email" name="email" value="<?= e($form['email'] ?? '') ?>" required>
                    </div>
                </div>
                <?php if (!empty($faculty)): ?>
                    <div class="erp-form-grid">
                        <div class="erp-form-field">
                            <label for="p_phone">Phone Number</label>
                            <input id="p_phone" type="text" name="phone" value="<?= e($form['phone'] ?? '') ?>" placeholder="Optional contact number">
                        </div>
                        <div class="erp-form-field">
                            <label for="p_qual">Qualification</label>
                            <input id="p_qual" type="text" name="qualification" value="<?= e($form['qualification'] ?? '') ?>" placeholder="e.g., M.Tech, Ph.D.">
                        </div>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <div class="erp-form-grid">
                    <div class="erp-form-field">
                        <label for="p_stu_name">Full Name</label>
                        <input id="p_stu_name" type="text" value="<?= e($student['fullname'] ?? '') ?>" disabled>
                        <small>Contact Administration to update your official enrollment name.</small>
                    </div>
                    <div class="erp-form-field">
                        <label for="p_email">Email Address <span class="erp-required">*</span></label>
                        <input id="p_email" type="email" name="email" value="<?= e($form['email'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="erp-form-grid">
                    <div class="erp-form-field">
                        <label for="p_phone">Phone Number</label>
                        <input id="p_phone" type="text" name="phone" value="<?= e($form['phone'] ?? '') ?>">
                    </div>
                    <div class="erp-form-field">
                        <label for="p_gender">Gender</label>
                        <select id="p_gender" name="gender">
                            <option value="">-- Select --</option>
                            <?php foreach (['Male', 'Female', 'Other'] as $g): ?>
                                <option value="<?= e($g) ?>" <?= ($form['gender'] ?? '') === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="erp-form-grid">
                    <div class="erp-form-field">
                        <label for="p_dob">Date of Birth</label>
                        <input id="p_dob" type="date" name="dob" value="<?= e($form['dob'] ?? '') ?>">
                    </div>
                    <div class="erp-form-field">
                        <label for="p_gname">Guardian Name</label>
                        <input id="p_gname" type="text" name="guardian_name" value="<?= e($form['guardian_name'] ?? '') ?>">
                    </div>
                </div>
                <div class="erp-form-field">
                    <label for="p_gphone">Guardian Phone</label>
                    <input id="p_gphone" type="text" name="guardian_phone" value="<?= e($form['guardian_phone'] ?? '') ?>">
                </div>
                <div class="erp-form-field">
                    <label for="p_address">Address</label>
                    <textarea id="p_address" name="address" rows="3"><?= e($form['address'] ?? '') ?></textarea>
                </div>
            <?php endif; ?>

            <div class="erp-form-actions">
                <button type="submit" class="erp-btn">Save Personal Details</button>
                <a href="<?= site_url($accountType === 'student' ? 'student' : '/') ?>" class="erp-btn erp-btn-secondary">Back</a>
            </div>
        </form>
    </div>

    <div class="erp-panel">
        <div class="erp-panel-header">
            <h2>Change Password</h2>
        </div>

        <?php if (!empty($passwordError)): ?>
            <div class="erp-alert erp-alert-error" role="alert"><?= erpIcon('alert-circle', 16) ?><span><?= e($passwordError) ?></span></div>
        <?php endif; ?>

        <form method="POST" action="<?= site_url('profile/password') ?>" class="erp-form">
            <?= csrf_field() ?>
            <div class="erp-form-field">
                <label for="pw_current">Current Password <span class="erp-required">*</span></label>
                <input id="pw_current" type="password" name="current_password" required autocomplete="current-password">
            </div>
            <div class="erp-form-field">
                <label for="pw_new">New Password <span class="erp-required">*</span></label>
                <input id="pw_new" type="password" name="new_password" minlength="<?= (int)$minPasswordLength ?>" required autocomplete="new-password" placeholder="Minimum <?= (int)$minPasswordLength ?> characters">
            </div>
            <div class="erp-form-field">
                <label for="pw_confirm">Confirm New Password <span class="erp-required">*</span></label>
                <input id="pw_confirm" type="password" name="confirm_password" minlength="<?= (int)$minPasswordLength ?>" required autocomplete="new-password">
            </div>
            <div class="erp-form-actions">
                <button type="submit" class="erp-btn">Update Password</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
