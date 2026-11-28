<?= $this->extend('layouts/auth_shell') ?>

<?= $this->section('head') ?>
<style>
    .auth-shell { min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 24px 16px; background: var(--bg-app); }
    .auth-card { width: 100%; max-width: 440px; background: var(--bg-surface); border: 1px solid var(--border); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); padding: 32px 28px; }
    .auth-brand { display: flex; align-items: center; gap: 10px; margin-bottom: 20px; }
    .auth-brand-title strong { display: block; font-size: 16px; color: var(--text-primary); }
    .auth-brand-title small { display: block; font-size: 12px; color: var(--text-muted); }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<main class="auth-shell">
    <div class="auth-card">
        <div class="auth-brand">
            <span class="erp-logo">D</span>
            <div class="auth-brand-title">
                <strong>DBSIS ERP</strong>
                <small>Super Administrator Setup</small>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div class="erp-alert <?= ($messageType ?? '') === 'success' ? 'erp-alert-success' : 'erp-alert-error' ?>" role="alert">
                <span><?= e($message) ?></span>
            </div>
        <?php endif; ?>

        <?php if ((int)$totalAdmins > 0): ?>
            <p style="color:var(--text-secondary);">Super administrator bootstrap is already complete.</p>
            <a href="<?= site_url('login') ?>" class="erp-btn" style="width:100%;">Go to Sign In</a>
        <?php else: ?>
            <form method="POST" action="<?= site_url('setup-admin') ?>" style="display:grid; gap:12px;">
                <?= csrf_field() ?>
                <div class="erp-form-field">
                    <label for="adm_name">Full Name</label>
                    <input id="adm_name" type="text" name="fullname" required>
                </div>
                <div class="erp-form-field">
                    <label for="adm_email">Email Address</label>
                    <input id="adm_email" type="email" name="email" required>
                </div>
                <div class="erp-form-field">
                    <label for="adm_pw">Password (min 8 chars)</label>
                    <input id="adm_pw" type="password" name="password" minlength="8" required>
                </div>
                <div class="erp-form-field">
                    <label for="adm_cpw">Confirm Password</label>
                    <input id="adm_cpw" type="password" name="confirm_password" minlength="8" required>
                </div>
                <button type="submit" class="erp-btn">Create Super Admin</button>
            </form>
        <?php endif; ?>
    </div>
</main>
<?= $this->endSection() ?>
