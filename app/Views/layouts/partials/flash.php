<?php if (!empty($flash)): ?>
    <?php
        $fType = $flash['type'] ?? 'info';
        $fClass = $fType === 'error' ? 'erp-alert-error' : ($fType === 'warning' ? 'erp-alert-warning' : ($fType === 'info' ? 'erp-alert-info' : 'erp-alert-success'));
        $fIcon = $fType === 'error' ? 'alert-circle' : ($fType === 'info' ? 'info' : 'check-circle');
    ?>
    <div class="erp-alert erp-flash <?= $fClass ?>" role="status">
        <?= erpIcon($fIcon, 16) ?>
        <span><?= e($flash['message'] ?? '') ?></span>
    </div>
<?php endif; ?>
