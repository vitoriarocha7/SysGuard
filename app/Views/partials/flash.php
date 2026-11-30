<?php

declare(strict_types=1);

use App\Support\Flash;

$flashMessages = Flash::pull();
if ($flashMessages === []) {
    return;
}
?>
<div class="container flash-stack" aria-live="polite">
    <?php foreach ($flashMessages as $flashMessage): ?>
        <?php
        $type = in_array($flashMessage['type'], ['success', 'error', 'warning', 'info'], true)
            ? $flashMessage['type']
            : 'info';
        ?>
        <div class="alert alert-<?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>">
            <span class="alert-icon" aria-hidden="true">
                <?= $type === 'success' ? '✓' : ($type === 'error' ? '!' : ($type === 'warning' ? '!' : 'i')) ?>
            </span>
            <span><?= e($flashMessage['message']) ?></span>
        </div>
    <?php endforeach; ?>
</div>
