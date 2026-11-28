<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Access Denied | DBSIS ERP</title>
    <link rel="stylesheet" href="<?= base_url('css/erp.css?v=' . (int)(@filemtime(FCPATH . 'css/erp.css') ?: time())) ?>">
</head>
<body>
    <main class="erp-denied-shell">
        <div class="erp-denied-box" role="alert">
            <h1>403 - Access Denied</h1>
            <?php if (!empty($customMessage)): ?>
                <p><?= e($customMessage) ?></p>
            <?php else: ?>
                <p>You do not have permission (<code><?= e($permissionName ?? 'restricted') ?></code>) to access this page.</p>
            <?php endif; ?>
            <a href="<?= e($homeUrl ?? site_url('/')) ?>" class="erp-btn">Go to Dashboard</a>
        </div>
    </main>
</body>
</html>
