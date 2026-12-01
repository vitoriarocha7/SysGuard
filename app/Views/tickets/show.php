<?php

declare(strict_types=1);

use App\Models\Ticket;

$statusOrder = ['pendente' => 0, 'em_atendimento' => 1, 'resolvido' => 2];
$currentStatusIndex = $statusOrder[$ticket['status']] ?? 0;
$timelineSteps = [
    ['key' => 'pendente', 'label' => 'Pendente', 'hint' => 'Chamado aguardando triagem'],
    ['key' => 'em_atendimento', 'label' => 'Em atendimento', 'hint' => 'Equipe de TI atuando'],
    ['key' => 'resolvido', 'label' => 'Resolvido', 'hint' => 'Atendimento concluído'],
];
?>
<div class="breadcrumb">
    <a href="<?= e(url('tickets')) ?>">Chamados</a>
    <span aria-hidden="true">/</span>
    <span>#<?= e(str_pad((string) $ticket['id'], 4, '0', STR_PAD_LEFT)) ?></span>
</div>

<section class="page-heading ticket-heading">
    <div>
        <div class="ticket-heading-meta">
            <span class="badge <?= e(Ticket::statusClass((string) $ticket['status'])) ?>"><?= e(Ticket::statusLabel((string) $ticket['status'])) ?></span>
            <span class="badge <?= e(Ticket::priorityClass((string) $ticket['prioridade'])) ?>">Prioridade <?= e(Ticket::priorityLabel((string) $ticket['prioridade'])) ?></span>
            <span class="ticket-id">#<?= e(str_pad((string) $ticket['id'], 4, '0', STR_PAD_LEFT)) ?></span>
        </div>
        <h1><?= e($ticket['titulo']) ?></h1>
        <p class="muted">Aberto em <?= e(format_datetime((string) $ticket['created_at'])) ?> por <?= e($ticket['autor_nome']) ?>.</p>
    </div>
    <div class="heading-actions">
        <?php if ($canEdit): ?>
            <a class="button button-secondary" href="<?= e(url('tickets/' . (int) $ticket['id'] . '/edit')) ?>">Editar</a>
        <?php endif; ?>
        <?php if ($canDelete): ?>
            <form method="post" action="<?= e(url('tickets/' . (int) $ticket['id'] . '/delete')) ?>" class="inline-form">
                <?= csrf_field() ?>
                <button type="submit" class="button button-danger-ghost" data-confirm="Tem certeza que deseja excluir este chamado? Esta ação não pode ser desfeita.">Excluir</button>
            </form>
        <?php endif; ?>
    </div>
</section>

<?php if ($errors !== []): ?>
    <div class="alert alert-error" role="alert">
        <span class="alert-icon" aria-hidden="true">!</span>
        <span>Não foi possível salvar o atendimento. Corrija os campos indicados.</span>
    </div>
<?php endif; ?>

<div class="show-layout">
    <div class="show-main">
        <section class="panel">
            <div class="panel-heading">
                <div>
                    <h2>Detalhes do chamado</h2>
                    <p class="muted">Informações registradas pela pessoa solicitante.</p>
                </div>
                <span class="category-chip"><?= e(Ticket::categoryLabel((string) $ticket['categoria'])) ?></span>
            </div>

            <div class="description-content"><?= nl2br(e((string) $ticket['descricao'])) ?></div>

            <dl class="meta-grid">
                <div>
                    <dt>Categoria</dt>
                    <dd><?= e(Ticket::categoryLabel((string) $ticket['categoria'])) ?></dd>
                </div>
                <div>
                    <dt>Prioridade</dt>
                    <dd><?= e(Ticket::priorityLabel((string) $ticket['prioridade'])) ?></dd>
                </div>
                <div>
                    <dt>Status</dt>
                    <dd><?= e(Ticket::statusLabel((string) $ticket['status'])) ?></dd>
                </div>
                <div>
                    <dt>Abertura</dt>
                    <dd><?= e(format_datetime((string) $ticket['created_at'])) ?></dd>
                </div>
                <div>
                    <dt>Última atualização</dt>
                    <dd><?= e(format_datetime((string) $ticket['updated_at'])) ?></dd>
                </div>
                <?php if ($isAdmin): ?>
                    <div>
                        <dt>Autor</dt>
                        <dd><?= e($ticket['autor_nome']) ?><br><span class="muted small"><?= e($ticket['autor_email']) ?></span></dd>
                    </div>
                <?php endif; ?>
            </dl>
        </section>

        <section class="panel response-panel">
            <div class="panel-heading">
                <div>
                    <h2>Resposta do administrador</h2>
                    <p class="muted">Retorno oficial da equipe de TI.</p>
                </div>
                <?php if (!empty($ticket['resposta'])): ?>
                    <span class="badge badge-success">Respondido</span>
                <?php else: ?>
                    <span class="badge badge-neutral">Aguardando</span>
                <?php endif; ?>
            </div>

            <?php if (!empty($ticket['resposta'])): ?>
                <div class="response-content"><?= nl2br(e((string) $ticket['resposta'])) ?></div>
            <?php else: ?>
                <p class="muted">Ainda não há uma resposta registrada para este chamado.</p>
            <?php endif; ?>
        </section>

        <section class="panel comments-panel" aria-labelledby="comentarios-titulo">
            <div class="panel-heading">
                <div>
                    <h2 id="comentarios-titulo">Histórico de comentários</h2>
                    <p class="muted">Conversa entre o solicitante e a equipe de TI, em ordem cronológica.</p>
                </div>
                <span class="badge badge-neutral"><?= e(count($comments)) ?> comentário<?= count($comments) === 1 ? '' : 's' ?></span>
            </div>

            <?php if ($comments === []): ?>
                <p class="muted">Nenhum comentário registrado ainda. Use o formulário abaixo para iniciar o histórico.</p>
            <?php else: ?>
                <ol class="comment-list">
                    <?php foreach ($comments as $comment): ?>
                        <?php
                        $commentAuthor = (string) ($comment['autor_nome'] ?? 'Usuário removido');
                        $commentIsAdmin = ($comment['autor_perfil'] ?? '') === 'administrador';
                        ?>
                        <li class="comment-item<?= $commentIsAdmin ? ' is-staff' : '' ?>">
                            <span class="comment-avatar" aria-hidden="true"><?= e(user_initials($commentAuthor)) ?></span>
                            <div class="comment-content">
                                <div class="comment-meta">
                                    <strong><?= e($commentAuthor) ?></strong>
                                    <span class="badge <?= $commentIsAdmin ? 'badge-info' : 'badge-neutral' ?>">
                                        <?= $commentIsAdmin ? 'Equipe de TI' : 'Solicitante' ?>
                                    </span>
                                    <time datetime="<?= e((string) $comment['created_at']) ?>"><?= e(format_datetime((string) $comment['created_at'])) ?></time>
                                </div>
                                <div class="comment-body"><?= nl2br(e((string) $comment['body'])) ?></div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>

            <?php $commentErrors = $commentError !== null ? ['comentario' => $commentError] : []; ?>
            <form method="post" action="<?= e(url('tickets/' . (int) $ticket['id'] . '/comentarios')) ?>" class="form-stack comment-form" novalidate>
                <?= csrf_field() ?>

                <div class="field<?= invalid_class($commentErrors, 'comentario') ?>">
                    <label for="comentario">Adicionar comentário</label>
                    <textarea
                        id="comentario"
                        name="comentario"
                        rows="4"
                        maxlength="2000"
                        placeholder="Complemente as informações ou responda à equipe de TI."
                        <?= isset($commentErrors['comentario']) ? 'aria-invalid="true" aria-describedby="error-comentario"' : '' ?>
                    ><?= e($commentBody) ?></textarea>
                    <small class="field-hint">Máximo de 2.000 caracteres. Visível apenas para você e para a administração.</small>
                    <?= field_error($commentErrors, 'comentario') ?>
                </div>

                <div class="form-actions">
                    <button type="submit" class="button button-secondary">Publicar comentário</button>
                </div>
            </form>
        </section>

        <?php if ($isAdmin): ?>
            <section class="panel admin-panel">
                <div class="panel-heading">
                    <div>
                        <h2>Atendimento</h2>
                        <p class="muted">Atualize o status conforme o fluxo e registre a resposta ao funcionário.</p>
                    </div>
                    <span class="admin-chip">Área administrativa</span>
                </div>

                <form method="post" action="<?= e(url('tickets/' . (int) $ticket['id'] . '/atendimento')) ?>" class="form-stack" novalidate>
                    <?= csrf_field() ?>

                    <div class="field<?= invalid_class($errors, 'status') ?>">
                        <label for="status">Status do atendimento</label>
                        <select id="status" name="status" required <?= isset($errors['status']) ? 'aria-invalid="true" aria-describedby="error-status"' : '' ?>>
                            <?php foreach ($statusOptions as $statusValue => $statusLabel): ?>
                                <option value="<?= e($statusValue) ?>" <?= $formStatus === $statusValue ? 'selected' : '' ?>><?= e($statusLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="field-hint">Fluxo permitido: Pendente → Em atendimento → Resolvido. Não é possível retroceder.</small>
                        <?= field_error($errors, 'status') ?>
                    </div>

                    <div class="field<?= invalid_class($errors, 'resposta') ?>">
                        <label for="resposta">Resposta ao funcionário</label>
                        <textarea
                            id="resposta"
                            name="resposta"
                            rows="6"
                            maxlength="5000"
                            placeholder="Descreva a análise, a solução aplicada ou a próxima etapa."
                            <?= isset($errors['resposta']) ? 'aria-invalid="true" aria-describedby="error-resposta"' : '' ?>
                        ><?= e($formResponse) ?></textarea>
                        <small class="field-hint">Máximo de 5.000 caracteres. A saída é escapada para prevenir XSS.</small>
                        <?= field_error($errors, 'resposta') ?>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="button button-primary">Salvar atendimento</button>
                    </div>
                </form>
            </section>
        <?php endif; ?>
    </div>

    <aside class="side-stack">
        <section class="panel compact-panel">
            <div class="panel-heading">
                <div>
                    <h2>Fluxo</h2>
                    <p class="muted">Progresso do atendimento.</p>
                </div>
            </div>

            <ol class="timeline">
                <?php foreach ($timelineSteps as $index => $step): ?>
                    <?php
                    $state = $index < $currentStatusIndex
                        ? 'is-complete'
                        : ($index === $currentStatusIndex ? 'is-current' : 'is-pending');
                    ?>
                    <li class="timeline-item <?= e($state) ?>">
                        <span class="timeline-dot" aria-hidden="true"><?= $index < $currentStatusIndex ? '✓' : ($index + 1) ?></span>
                        <div>
                            <strong><?= e($step['label']) ?></strong>
                            <p><?= e($step['hint']) ?></p>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>

        <section class="panel compact-panel">
            <p class="eyebrow">Permissões aplicadas</p>
            <ul class="mini-checks">
                <?php if ($isAdmin): ?>
                    <li>Você pode visualizar e excluir qualquer chamado.</li>
                    <li>Somente administradores alteram status e resposta.</li>
                    <li>O avanço de status segue a ordem obrigatória.</li>
                <?php else: ?>
                    <li>Você visualiza somente os chamados do seu usuário.</li>
                    <li>Edição e exclusão apenas enquanto pendente.</li>
                    <li>Status e resposta são controlados pela administração.</li>
                <?php endif; ?>
                <li>Toda operação é verificada novamente no servidor.</li>
            </ul>
        </section>

        <a class="button button-secondary button-block" href="<?= e(url('tickets')) ?>">← Voltar para a lista</a>
    </aside>
</div>
