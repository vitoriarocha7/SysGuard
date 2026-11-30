<?php

declare(strict_types=1);

$formAction = url('tickets/create');
$submitLabel = 'Abrir chamado';
$cancelUrl = url('tickets');
?>
<div class="breadcrumb">
    <a href="<?= e(url('tickets')) ?>">Chamados</a>
    <span aria-hidden="true">/</span>
    <span>Novo chamado</span>
</div>

<section class="page-heading page-heading-compact">
    <div>
        <p class="eyebrow">Nova solicitação</p>
        <h1>Abrir chamado</h1>
        <p class="muted">Descreva o problema com o máximo de contexto para acelerar o atendimento.</p>
    </div>
</section>

<div class="content-columns">
    <section class="panel">
        <?php require BASE_PATH . '/app/Views/tickets/_form.php'; ?>
    </section>

    <aside class="side-stack">
        <section class="panel compact-panel">
            <p class="eyebrow">Como funciona</p>
            <ol class="step-list">
                <li>
                    <span class="step-number">1</span>
                    <div><strong>Chamado pendente</strong><p>Todo novo chamado entra na fila com status Pendente.</p></div>
                </li>
                <li>
                    <span class="step-number">2</span>
                    <div><strong>Triagem da TI</strong><p>O administrador assume o chamado e registra a resposta.</p></div>
                </li>
                <li>
                    <span class="step-number">3</span>
                    <div><strong>Resolução</strong><p>Após a conclusão, o status passa a Resolvido e fica somente para consulta.</p></div>
                </li>
            </ol>
        </section>

        <div class="info-strip info-strip-compact">
            <span class="info-strip-icon" aria-hidden="true">⌁</span>
            <div>
                <strong>Você só verá seus chamados.</strong>
                <p>O autor é vinculado automaticamente ao seu usuário autenticado.</p>
            </div>
        </div>
    </aside>
</div>
