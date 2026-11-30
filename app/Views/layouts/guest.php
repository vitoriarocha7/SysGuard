<?php

declare(strict_types=1);

use App\Csrf;
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
    <title><?= e($pageTitle ?? 'SysGuard') ?></title>
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="auth-body">
<a class="skip-link" href="#conteudo">Pular para o conteúdo</a>

<div class="auth-shell">
    <aside class="auth-aside">
        <a class="brand brand-light" href="<?= e(url('login')) ?>" aria-label="SysGuard">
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

        <div class="auth-aside-copy">
            <p class="eyebrow eyebrow-light">Suporte com controle</p>
            <h1>Segurança que acompanha cada chamado.</h1>
            <p>Um único lugar para abrir, acompanhar e resolver solicitações de TI — com permissões verificadas em cada acesso.</p>

            <ul class="security-list">
                <li><span class="check-dot" aria-hidden="true"></span> Funcionários acessam somente os próprios chamados</li>
                <li><span class="check-dot" aria-hidden="true"></span> Administradores controlam o fluxo de atendimento</li>
                <li><span class="check-dot" aria-hidden="true"></span> Sessões protegidas, CSRF e auditoria de ações</li>
            </ul>
        </div>

        <div class="auth-aside-footer">
            <span class="status-pulse" aria-hidden="true"></span>
            Ambiente protegido · Acesso monitorado
        </div>
    </aside>

    <main id="conteudo" class="auth-main">
        <?php require BASE_PATH . '/app/Views/partials/flash.php'; ?>
        <?= $content ?>
        <p class="auth-footer">SysGuard © <?= e(date('Y')) ?> · Sistema interno de chamados</p>
    </main>
</div>

<script src="assets/js/app.js" defer></script>
</body>
</html>
