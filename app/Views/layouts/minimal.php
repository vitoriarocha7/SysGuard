<?php

declare(strict_types=1);
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'SysGuard') ?></title>
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="minimal-body">
<main id="conteudo" class="minimal-shell">
    <a class="brand" href="<?= e(url('login')) ?>" aria-label="SysGuard">
        <span class="brand-mark" aria-hidden="true">
            <svg viewBox="0 0 24 24" role="img" focusable="false">
                <path d="M12 2.5 20 6v5.2c0 4.9-3.3 8.7-8 10.3-4.7-1.6-8-5.4-8-10.3V6l8-3.5Z" fill="none" stroke="currentColor" stroke-width="1.8"/>
                <path d="m8.6 12.1 2.2 2.2 4.7-4.8" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </span>
        <span>
            <strong>SysGuard</strong>
            <small>Central de chamados</small>
        </span>
    </a>
    <?= $content ?>
</main>
</body>
</html>
