<?= $this->extend('layouts/auth_shell') ?>

<?= $this->section('head') ?>
<style>
    .auth-shell { min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 24px 16px; background: var(--bg-app); }
    .auth-card { width: 100%; max-width: 400px; background: var(--bg-surface); border: 1px solid var(--border); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); padding: 32px 28px; }
    .auth-brand { display: flex; align-items: center; gap: 10px; margin-bottom: 22px; }
    .auth-brand-title strong { display: block; font-size: 16px; color: var(--text-primary); line-height: 1.2; }
    .auth-brand-title small { display: block; font-size: 12px; color: var(--text-muted); }
    .auth-card h1 { margin: 0 0 4px; font-size: 20px; font-weight: 600; letter-spacing: -0.02em; color: var(--text-primary); }
    .auth-subtitle { margin: 0 0 22px; font-size: 13px; color: var(--text-muted); }
    .auth-footer { margin-top: 18px; font-size: 12px; color: var(--text-muted); text-align: center; }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<main class="auth-shell">
    <div class="auth-card">
        <div class="auth-brand">
            <span class="erp-logo">D</span>
            <div class="auth-brand-title">
                <strong>DBSIS</strong>
                <small>College ERP Administration</small>
            </div>
        </div>

        <h1>Sign in</h1>
        <p class="auth-subtitle">Enter your account credentials to access the console.</p>

        <?php if (!empty($error)): ?>
            <div class="erp-alert erp-alert-error" role="alert">
                <?= erpIcon('alert-circle', 16) ?>
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= site_url('login') ?>">
            <?= csrf_field() ?>
            <div class="erp-form-field">
                <label for="login_email">Email address or Admission No</label>
                <input id="login_email" type="text" name="email" autocomplete="username" placeholder="name@dbsis.com or DBSIS-2026-0001" value="<?= e($identifier ?? '') ?>" required>
            </div>

            <div class="erp-form-field">
                <label for="login_password">Password</label>
                <input id="login_password" type="password" name="password" autocomplete="current-password" placeholder="Enter your password" required>
            </div>

            <button type="submit" class="erp-btn" style="width:100%;height:40px;margin-top:6px;">Sign in</button>
        </form>
    </div>
    <div class="auth-footer">© <?= date('Y') ?> DBSIS College ERP Management System</div>
</main>
<?= $this->endSection() ?>
