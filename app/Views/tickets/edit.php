<?php

declare(strict_types=1);

use App\Models\Ticket;

$formAction = url('tickets/' . (int) $ticket['id'] . '/edit');
$submitLabel = 'Salvar alterações';
$cancelUrl = url('tickets/' . (int) $ticket['id']);
?>
<div class="breadcrumb">
    <a href="<?= e(url('tickets')) ?>">Chamados</a>
    <span aria-hidden="true">/</span>
    <a href="<?= e(url('tickets/' . (int) $ticket['id'])) ?>">#<?= e($ticket['id']) ?></a>
    <span aria-hidden="true">/</span>
    <span>Editar</span>
</div>

<section class="page-heading page-heading-compact">
    <div>
        <p class="eyebrow">Chamado #<?= e($ticket['id']) ?></p>
        <h1>Editar chamado</h1>
        <p class="muted">Somente chamados com status <strong><?= e(Ticket::statusLabel((string) $ticket['status'])) ?></strong> podem ser alterados por funcionários.</p>
    </div>
</section>

<div class="content-columns">
    <section class="panel">
        <?php require BASE_PATH . '/app/Views/tickets/_form.php'; ?>
    </section>

    <aside class="side-stack">
        <section class="panel compact-panel">
            <p class="eyebrow">Regras de edição</p>
            <ul class="mini-checks">
                <li>O autor e o status não podem ser alterados pelo formulário.</li>
                <li>Edição liberada apenas enquanto o chamado está pendente.</li>
                <li>Após o início do atendimento, o conteúdo fica somente para consulta.</li>
                <li>O servidor valida a propriedade do registro em cada requisição.</li>
            </ul>
        </section>
    </aside>
</div>
