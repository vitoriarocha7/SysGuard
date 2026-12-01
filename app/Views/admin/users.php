<?php

declare(strict_types=1);

$paginationFilters = $search !== '' ? ['q' => $search] : [];
$from = $result['total'] > 0 ? (($result['page'] - 1) * $result['per_page']) + 1 : 0;
$to = min($result['total'], $result['page'] * $result['per_page']);
$startPage = max(1, $result['page'] - 2);
$endPage = min($result['total_pages'], $result['page'] + 2);
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Administração</p>
        <h1>Gestão de usuários</h1>
        <p class="muted">Ative ou bloqueie contas e altere o perfil de acesso com registro de auditoria.</p>
    </div>
    <div class="heading-actions">
        <a class="button button-secondary" href="<?= e(url('admin')) ?>">Voltar ao painel</a>
    </div>
</section>

<div class="stats-grid" aria-label="Indicadores de usuários">
    <div class="stat-card stat-neutral">
        <span class="stat-label">Total</span>
        <strong class="stat-value"><?= e($stats['total']) ?></strong>
        <span class="stat-foot">Contas cadastradas</span>
    </div>
    <div class="stat-card stat-success">
        <span class="stat-label">Ativos</span>
        <strong class="stat-value"><?= e($stats['ativos']) ?></strong>
        <span class="stat-foot">Podem autenticar</span>
    </div>
    <div class="stat-card stat-warning">
        <span class="stat-label">Inativos</span>
        <strong class="stat-value"><?= e($stats['inativos']) ?></strong>
        <span class="stat-foot">Acesso bloqueado</span>
    </div>
    <div class="stat-card stat-info">
        <span class="stat-label">Administradores</span>
        <strong class="stat-value"><?= e($stats['administradores']) ?></strong>
        <span class="stat-foot"><?= e($stats['funcionarios']) ?> funcionário<?= $stats['funcionarios'] === 1 ? '' : 's' ?></span>
    </div>
</div>

<section class="panel filter-panel" aria-labelledby="filtros-usuarios">
    <div class="panel-heading">
        <div>
            <h2 id="filtros-usuarios">Pesquisar usuários</h2>
            <p class="muted">Busque por nome ou e-mail.</p>
        </div>
        <?php if ($paginationFilters !== []): ?>
            <a class="text-link" href="<?= e(url('admin/users')) ?>">Limpar filtro</a>
        <?php endif; ?>
    </div>

    <form method="get" action="<?= e(url('admin/users')) ?>" class="filter-form">
        <input type="hidden" name="r" value="admin/users">
        <div class="field filter-search">
            <label for="q">Buscar</label>
            <input type="search" id="q" name="q" value="<?= e($search) ?>" maxlength="100" placeholder="Nome ou e-mail">
        </div>
        <div class="filter-actions">
            <button type="submit" class="button button-secondary">Filtrar</button>
        </div>
    </form>
</section>

<section class="panel" aria-labelledby="lista-usuarios">
    <div class="panel-heading">
        <div>
            <h2 id="lista-usuarios">Contas</h2>
            <p class="muted"><?= e($result['total']) ?> usuário<?= $result['total'] === 1 ? '' : 's' ?> encontrado<?= $result['total'] === 1 ? '' : 's' ?></p>
        </div>
        <?php if ($result['total'] > 0): ?>
            <span class="result-range"><?= e($from) ?>–<?= e($to) ?> de <?= e($result['total']) ?></span>
        <?php endif; ?>
    </div>

    <?php if ($result['items'] === []): ?>
        <div class="empty-state">
            <span class="empty-icon" aria-hidden="true">◇</span>
            <h3>Nenhum usuário encontrado</h3>
            <p>Tente remover o filtro ou pesquisar por outro termo.</p>
            <a class="button button-secondary" href="<?= e(url('admin/users')) ?>">Limpar filtro</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Usuário</th>
                        <th scope="col">Perfil</th>
                        <th scope="col">Situação</th>
                        <th scope="col">Chamados</th>
                        <th scope="col">Cadastro</th>
                        <th scope="col">Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($result['items'] as $account): ?>
                    <?php
                    $accountId = (int) $account['id'];
                    $isSelf = $accountId === (int) $user['id'];
                    $isActive = (int) $account['active'] === 1;
                    $isAdminAccount = $account['perfil'] === 'administrador';
                    ?>
                    <tr>
                        <td>
                            <div class="user-cell">
                                <span class="avatar avatar-small" aria-hidden="true"><?= e(user_initials((string) $account['nome'])) ?></span>
                                <span>
                                    <strong><?= e($account['nome']) ?><?= $isSelf ? ' (você)' : '' ?></strong>
                                    <small class="muted"><?= e($account['email']) ?></small>
                                </span>
                            </div>
                        </td>
                        <td>
                            <span class="badge <?= $isAdminAccount ? 'badge-info' : 'badge-neutral' ?>"><?= e(role_label((string) $account['perfil'])) ?></span>
                        </td>
                        <td>
                            <span class="badge <?= $isActive ? 'badge-success' : 'badge-danger' ?>"><?= $isActive ? 'Ativo' : 'Inativo' ?></span>
                        </td>
                        <td><?= e((int) $account['tickets_count']) ?></td>
                        <td class="nowrap muted"><?= e(format_datetime((string) $account['created_at'])) ?></td>
                        <td>
                            <?php if ($isSelf): ?>
                                <span class="muted small">Sua conta</span>
                            <?php else: ?>
                                <div class="row-actions">
                                    <form method="post" action="<?= e(url('admin/users/' . $accountId . '/active')) ?>" class="inline-form">
                                        <?= csrf_field() ?>
                                        <button
                                            type="submit"
                                            class="button button-small <?= $isActive ? 'button-danger-ghost' : 'button-secondary' ?>"
                                            data-confirm="<?= $isActive
                                                ? 'Desativar esta conta? O usuário perderá o acesso imediatamente.'
                                                : 'Reativar esta conta e permitir o acesso novamente?' ?>"
                                        ><?= $isActive ? 'Desativar' : 'Reativar' ?></button>
                                    </form>
                                    <form method="post" action="<?= e(url('admin/users/' . $accountId . '/role')) ?>" class="inline-form">
                                        <?= csrf_field() ?>
                                        <button
                                            type="submit"
                                            class="button button-small button-ghost"
                                            data-confirm="<?= $isAdminAccount
                                                ? 'Rebaixar este administrador para funcionário?'
                                                : 'Promover este funcionário a administrador?' ?>"
                                        ><?= $isAdminAccount ? 'Rebaixar' : 'Promover' ?></button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($result['total_pages'] > 1): ?>
            <nav class="pagination" aria-label="Paginação de usuários">
                <?php if ($result['page'] > 1): ?>
                    <a class="page-link" href="<?= e(url('admin/users', array_merge($paginationFilters, ['page' => $result['page'] - 1]))) ?>">← Anterior</a>
                <?php else: ?>
                    <span class="page-link is-disabled">← Anterior</span>
                <?php endif; ?>

                <span class="page-numbers">
                    <?php if ($startPage > 1): ?>
                        <a class="page-link" href="<?= e(url('admin/users', array_merge($paginationFilters, ['page' => 1]))) ?>">1</a>
                        <?php if ($startPage > 2): ?><span class="page-ellipsis">…</span><?php endif; ?>
                    <?php endif; ?>

                    <?php for ($pageNumber = $startPage; $pageNumber <= $endPage; $pageNumber++): ?>
                        <a
                            class="page-link<?= $pageNumber === $result['page'] ? ' is-current' : '' ?>"
                            href="<?= e(url('admin/users', array_merge($paginationFilters, ['page' => $pageNumber]))) ?>"
                            <?= $pageNumber === $result['page'] ? 'aria-current="page"' : '' ?>
                        ><?= e($pageNumber) ?></a>
                    <?php endfor; ?>

                    <?php if ($endPage < $result['total_pages']): ?>
                        <?php if ($endPage < $result['total_pages'] - 1): ?><span class="page-ellipsis">…</span><?php endif; ?>
                        <a class="page-link" href="<?= e(url('admin/users', array_merge($paginationFilters, ['page' => $result['total_pages']]))) ?>"><?= e($result['total_pages']) ?></a>
                    <?php endif; ?>
                </span>

                <?php if ($result['page'] < $result['total_pages']): ?>
                    <a class="page-link" href="<?= e(url('admin/users', array_merge($paginationFilters, ['page' => $result['page'] + 1]))) ?>">Próxima →</a>
                <?php else: ?>
                    <span class="page-link is-disabled">Próxima →</span>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>

<section class="panel compact-panel">
    <p class="eyebrow">Regras de segurança</p>
    <ul class="mini-checks">
        <li>Contas desativadas não conseguem autenticar e têm a sessão encerrada.</li>
        <li>Você não pode desativar nem rebaixar a própria conta.</li>
        <li>O sistema impede remover o último administrador ativo.</li>
        <li>Toda alteração de perfil ou situação é registrada na auditoria.</li>
    </ul>
</section>
