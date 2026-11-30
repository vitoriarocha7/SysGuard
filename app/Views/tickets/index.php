<?php

declare(strict_types=1);

use App\Models\Ticket;

$paginationFilters = array_filter($filters, static fn (string $value): bool => $value !== '');
$from = $result['total'] > 0 ? (($result['page'] - 1) * $result['per_page']) + 1 : 0;
$to = min($result['total'], $result['page'] * $result['per_page']);
$startPage = max(1, $result['page'] - 2);
$endPage = min($result['total_pages'], $result['page'] + 2);
?>
<section class="page-heading">
    <div>
        <p class="eyebrow"><?= $isAdmin ? 'Administração' : 'Área do funcionário' ?></p>
        <h1><?= $isAdmin ? 'Todos os chamados' : 'Meus chamados' ?></h1>
        <p class="muted">
            <?= $isAdmin
                ? 'Gerencie o atendimento, consulte autores e acompanhe o fluxo de todos os registros.'
                : 'Consulte apenas as solicitações vinculadas ao seu usuário.' ?>
        </p>
    </div>
    <a class="button button-primary" href="<?= e(url('tickets/create')) ?>">+ Abrir chamado</a>
</section>

<section class="panel filter-panel" aria-labelledby="filtros-titulo">
    <div class="panel-heading">
        <div>
            <h2 id="filtros-titulo">Pesquisar e filtrar</h2>
            <p class="muted">Combine os critérios para localizar um chamado.</p>
        </div>
        <?php if ($paginationFilters !== []): ?>
            <a class="text-link" href="<?= e(url('tickets')) ?>">Limpar filtros</a>
        <?php endif; ?>
    </div>

    <form method="get" action="<?= e(url('tickets')) ?>" class="filter-form">
        <input type="hidden" name="r" value="tickets">

        <div class="field filter-search">
            <label for="q">Buscar</label>
            <input type="search" id="q" name="q" value="<?= e($filters['q']) ?>" maxlength="100" placeholder="Título ou descrição">
        </div>

        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Todos</option>
                <?php foreach (Ticket::STATUSES as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="priority">Prioridade</label>
            <select id="priority" name="priority">
                <option value="">Todas</option>
                <?php foreach (Ticket::PRIORITIES as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $filters['priority'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="category">Categoria</label>
            <select id="category" name="category">
                <option value="">Todas</option>
                <?php foreach (Ticket::CATEGORIES as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $filters['category'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-actions">
            <button type="submit" class="button button-secondary">Filtrar</button>
        </div>
    </form>
</section>

<section class="panel" aria-labelledby="lista-titulo">
    <div class="panel-heading">
        <div>
            <h2 id="lista-titulo">Resultados</h2>
            <p class="muted"><?= e($result['total']) ?> chamado<?= $result['total'] === 1 ? '' : 's' ?> encontrado<?= $result['total'] === 1 ? '' : 's' ?></p>
        </div>
        <?php if ($result['total'] > 0): ?>
            <span class="result-range"><?= e($from) ?>–<?= e($to) ?> de <?= e($result['total']) ?></span>
        <?php endif; ?>
    </div>

    <?php if ($result['items'] === []): ?>
        <div class="empty-state">
            <span class="empty-icon" aria-hidden="true">◇</span>
            <h3><?= $paginationFilters === [] ? 'Nenhum chamado por aqui' : 'Nenhum resultado para os filtros' ?></h3>
            <p>
                <?= $paginationFilters === []
                    ? 'Abra um chamado para solicitar suporte à equipe de TI.'
                    : 'Tente remover algum critério ou pesquisar por outro termo.' ?>
            </p>
            <?php if ($paginationFilters === []): ?>
                <a class="button button-primary" href="<?= e(url('tickets/create')) ?>">Abrir chamado</a>
            <?php else: ?>
                <a class="button button-secondary" href="<?= e(url('tickets')) ?>">Limpar filtros</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <?php
        $tickets = $result['items'];
        require BASE_PATH . '/app/Views/partials/ticket_table.php';
        ?>

        <?php if ($result['total_pages'] > 1): ?>
            <nav class="pagination" aria-label="Paginação de chamados">
                <?php if ($result['page'] > 1): ?>
                    <a class="page-link" href="<?= e(url('tickets', array_merge($paginationFilters, ['page' => $result['page'] - 1]))) ?>" aria-label="Página anterior">← Anterior</a>
                <?php else: ?>
                    <span class="page-link is-disabled">← Anterior</span>
                <?php endif; ?>

                <span class="page-numbers">
                    <?php if ($startPage > 1): ?>
                        <a class="page-link" href="<?= e(url('tickets', array_merge($paginationFilters, ['page' => 1]))) ?>">1</a>
                        <?php if ($startPage > 2): ?><span class="page-ellipsis">…</span><?php endif; ?>
                    <?php endif; ?>

                    <?php for ($pageNumber = $startPage; $pageNumber <= $endPage; $pageNumber++): ?>
                        <a
                            class="page-link<?= $pageNumber === $result['page'] ? ' is-current' : '' ?>"
                            href="<?= e(url('tickets', array_merge($paginationFilters, ['page' => $pageNumber]))) ?>"
                            <?= $pageNumber === $result['page'] ? 'aria-current="page"' : '' ?>
                        ><?= e($pageNumber) ?></a>
                    <?php endfor; ?>

                    <?php if ($endPage < $result['total_pages']): ?>
                        <?php if ($endPage < $result['total_pages'] - 1): ?><span class="page-ellipsis">…</span><?php endif; ?>
                        <a class="page-link" href="<?= e(url('tickets', array_merge($paginationFilters, ['page' => $result['total_pages']]))) ?>"><?= e($result['total_pages']) ?></a>
                    <?php endif; ?>
                </span>

                <?php if ($result['page'] < $result['total_pages']): ?>
                    <a class="page-link" href="<?= e(url('tickets', array_merge($paginationFilters, ['page' => $result['page'] + 1]))) ?>" aria-label="Próxima página">Próxima →</a>
                <?php else: ?>
                    <span class="page-link is-disabled">Próxima →</span>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
