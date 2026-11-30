<?php

declare(strict_types=1);

use App\Models\Ticket;

$firstName = preg_split('/\s+/u', trim((string) $user['nome']))[0] ?? $user['nome'];
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Painel do funcionário</p>
        <h1>Olá, <?= e($firstName) ?>.</h1>
        <p class="muted">Acompanhe suas solicitações de suporte e abra novos chamados quando precisar.</p>
    </div>
    <a class="button button-primary" href="<?= e(url('tickets/create')) ?>">+ Abrir chamado</a>
</section>

<div class="stats-grid" aria-label="Indicadores dos meus chamados">
    <a class="stat-card stat-warning" href="<?= e(url('tickets', ['status' => 'pendente'])) ?>">
        <span class="stat-label">Pendentes</span>
        <strong class="stat-value"><?= e($stats['pendente']) ?></strong>
        <span class="stat-foot">Aguardando atendimento</span>
    </a>
    <a class="stat-card stat-info" href="<?= e(url('tickets', ['status' => 'em_atendimento'])) ?>">
        <span class="stat-label">Em atendimento</span>
        <strong class="stat-value"><?= e($stats['em_atendimento']) ?></strong>
        <span class="stat-foot">Sendo tratados pela TI</span>
    </a>
    <a class="stat-card stat-success" href="<?= e(url('tickets', ['status' => 'resolvido'])) ?>">
        <span class="stat-label">Resolvidos</span>
        <strong class="stat-value"><?= e($stats['resolvido']) ?></strong>
        <span class="stat-foot">Atendimentos concluídos</span>
    </a>
    <a class="stat-card stat-neutral" href="<?= e(url('tickets')) ?>">
        <span class="stat-label">Total</span>
        <strong class="stat-value"><?= e($stats['total']) ?></strong>
        <span class="stat-foot">Chamados abertos por você</span>
    </a>
</div>

<section class="panel">
    <div class="panel-heading">
        <div>
            <h2>Chamados recentes</h2>
            <p class="muted">Últimas solicitações vinculadas ao seu usuário.</p>
        </div>
        <a class="text-link" href="<?= e(url('tickets')) ?>">Ver todos <span aria-hidden="true">→</span></a>
    </div>

    <?php if ($recent === []): ?>
        <div class="empty-state">
            <span class="empty-icon" aria-hidden="true">◇</span>
            <h3>Nenhum chamado ainda</h3>
            <p>Abra seu primeiro chamado para iniciar o acompanhamento com a equipe de TI.</p>
            <a class="button button-primary" href="<?= e(url('tickets/create')) ?>">Abrir primeiro chamado</a>
        </div>
    <?php else: ?>
        <?php
        $tickets = $recent;
        $isAdmin = false;
        require BASE_PATH . '/app/Views/partials/ticket_table.php';
        ?>
    <?php endif; ?>
</section>

<div class="info-strip">
    <span class="info-strip-icon" aria-hidden="true">⌁</span>
    <div>
        <strong>Acesso restrito ao seu usuário.</strong>
        <p>Seus chamados não ficam visíveis para outros funcionários. As verificações de permissão são feitas no servidor, mesmo em acessos diretos pela URL.</p>
    </div>
</div>
