<?php

declare(strict_types=1);

use App\Auth;
use App\Csrf;

$authUser = Auth::user();
$current = current_route();
$isAdmin = ($authUser['perfil'] ?? null) === 'administrador';
$active = static function (string $prefix) use ($current): string {
    return $current === $prefix || str_starts_with($current, $prefix . '/') ? ' is-active' : '';
};
$displayName = (string) ($authUser['nome'] ?? 'Visitante');
$firstName = preg_split('/\s+/u', trim($displayName))[0] ?? $displayName;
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
<body class="app-body">
<a class="skip-link" href="#conteudo">Pular para o conteúdo</a>

<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e(url($isAdmin ? 'admin' : 'dashboard')) ?>" aria-label="SysGuard - início">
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

        <nav class="main-nav" aria-label="Navegação principal">
            <?php if ($isAdmin): ?>
                <a class="nav-link<?= $current === 'admin' ? ' is-active' : '' ?>" href="<?= e(url('admin')) ?>">Painel</a>
                <a class="nav-link<?= $active('admin/users') ?>" href="<?= e(url('admin/users')) ?>">Usuários</a>
            <?php else: ?>
                <a class="nav-link<?= $current === 'dashboard' ? ' is-active' : '' ?>" href="<?= e(url('dashboard')) ?>">Meu painel</a>
            <?php endif; ?>
            <a class="nav-link<?= $active('tickets') ?>" href="<?= e(url('tickets')) ?>"><?= $isAdmin ? 'Todos os chamados' : 'Meus chamados' ?></a>
            <a class="button button-primary button-small" href="<?= e(url('tickets/create')) ?>">+ Novo chamado</a>
        </nav>

        <div class="user-menu">
            <div class="user-badge" title="<?= e($displayName) ?>">
                <span class="avatar" aria-hidden="true"><?= e(user_initials($displayName)) ?></span>
                <span class="user-copy">
                    <strong><?= e($firstName) ?></strong>
                    <small><?= e(role_label((string) $authUser['perfil'])) ?></small>
                </span>
            </div>
            <form method="post" action="<?= e(url('logout')) ?>" class="logout-form">
                <?= csrf_field() ?>
                <button type="submit" class="button button-ghost button-small" title="Encerrar sessão">Sair</button>
            </form>
        </div>
    </div>
</header>

<?php require BASE_PATH . '/app/Views/partials/flash.php'; ?>

<main id="conteudo" class="container page">
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <span><strong>SysGuard</strong> · Sistema seguro de chamados</span>
        <span>© <?= e(date('Y')) ?> · Acesso monitorado</span>
    </div>
</footer>

<script src="assets/js/app.js" defer></script>
</body>
</html>
