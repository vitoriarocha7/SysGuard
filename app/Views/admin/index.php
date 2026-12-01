<?php

declare(strict_types=1);

use App\Models\Ticket;
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Painel administrativo</p>
        <h1>Visão geral do suporte</h1>
        <p class="muted">Todos os chamados, indicadores em tempo real e trilha recente de auditoria.</p>
    </div>
    <div class="heading-actions">
        <a class="button button-secondary" href="<?= e(url('admin/users')) ?>">Gerenciar usuários</a>
        <a class="button button-secondary" href="<?= e(url('tickets')) ?>">Gerenciar chamados</a>
        <a class="button button-primary" href="<?= e(url('tickets/create')) ?>">+ Novo chamado</a>
    </div>
</section>

<div class="stats-grid" aria-label="Indicadores gerais">
    <a class="stat-card stat-warning" href="<?= e(url('tickets', ['status' => 'pendente'])) ?>">
        <span class="stat-label">Pendentes</span>
        <strong class="stat-value"><?= e($stats['pendente']) ?></strong>
        <span class="stat-foot">Aguardando triagem</span>
    </a>
    <a class="stat-card stat-info" href="<?= e(url('tickets', ['status' => 'em_atendimento'])) ?>">
        <span class="stat-label">Em atendimento</span>
        <strong class="stat-value"><?= e($stats['em_atendimento']) ?></strong>
        <span class="stat-foot">Em resolução</span>
    </a>
    <a class="stat-card stat-success" href="<?= e(url('tickets', ['status' => 'resolvido'])) ?>">
        <span class="stat-label">Resolvidos</span>
        <strong class="stat-value"><?= e($stats['resolvido']) ?></strong>
        <span class="stat-foot">Concluídos</span>
    </a>
    <a class="stat-card stat-neutral" href="<?= e(url('tickets')) ?>">
        <span class="stat-label">Total</span>
        <strong class="stat-value"><?= e($stats['total']) ?></strong>
        <span class="stat-foot"><?= e($usersCount) ?> usuários · <?= e($employeesCount) ?> funcionários</span>
    </a>
</div>

<div class="dashboard-columns">
    <section class="panel">
        <div class="panel-heading">
            <div>
                <h2>Chamados recentes</h2>
                <p class="muted">Últimas aberturas de todos os funcionários.</p>
            </div>
            <a class="text-link" href="<?= e(url('tickets')) ?>">Ver todos <span aria-hidden="true">→</span></a>
        </div>

        <?php if ($recent === []): ?>
            <div class="empty-state">
                <span class="empty-icon" aria-hidden="true">◇</span>
                <h3>Nenhum chamado registrado</h3>
                <p>Quando os funcionários abrirem solicitações, elas aparecerão aqui.</p>
            </div>
        <?php else: ?>
            <?php
            $tickets = $recent;
            $isAdmin = true;
            require BASE_PATH . '/app/Views/partials/ticket_table.php';
            ?>
        <?php endif; ?>
    </section>

    <aside class="side-stack">
        <section class="panel compact-panel">
            <div class="panel-heading">
                <div>
                    <h2>Auditoria</h2>
                    <p class="muted">Últimas ações registradas.</p>
                </div>
                <span class="live-dot" title="Registro ativo"><span></span> ativo</span>
            </div>

            <?php if ($audit === []): ?>
                <p class="muted">Nenhuma ação registrada.</p>
            <?php else: ?>
                <ol class="audit-list">
                    <?php foreach ($audit as $entry): ?>
                        <li>
                            <span class="audit-action"><?= e(audit_action_label((string) $entry['action'])) ?></span>
                            <span class="audit-meta">
                                <?= e($entry['usuario_nome'] ?? 'Sistema') ?>
                                · <?= e(format_datetime((string) $entry['created_at'])) ?>
                            </span>
                            <?php if (!empty($entry['details'])): ?>
                                <span class="audit-detail"><?= e($entry['details']) ?></span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>

        <section class="panel compact-panel security-panel">
            <p class="eyebrow">Controles ativos</p>
            <ul class="mini-checks">
                <li>Senhas com hash bcrypt</li>
                <li>Autorização por perfil no servidor</li>
                <li>Prepared statements em todas as consultas</li>
                <li>Token CSRF em operações de escrita</li>
                <li>Sessão regenerada e expiração por inatividade</li>
            </ul>
        </section>
    </aside>
</div>
