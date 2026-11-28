<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'DBSIS ERP') ?> | DBSIS ERP</title>
    <script>
    (function () {
        var t = localStorage.getItem('dbsis_theme');
        if (t !== 'dark' && t !== 'light') {
            t = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        document.documentElement.setAttribute('data-theme', t);
    })();
    </script>
    <link rel="stylesheet" href="<?= base_url('css/erp.css?v=' . (int)(@filemtime(FCPATH . 'css/erp.css') ?: time())) ?>">
    <?= $this->renderSection('head') ?>
</head>
<body>
<?= $this->renderSection('content') ?>
</body>
</html>
