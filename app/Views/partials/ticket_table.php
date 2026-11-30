<?php

declare(strict_types=1);

use App\Models\Ticket;

$showAuthor = (bool) ($isAdmin ?? false);
?>
<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th scope="col">Chamado</th>
                <th scope="col">Categoria</th>
                <th scope="col">Prioridade</th>
                <th scope="col">Status</th>
                <?php if ($showAuthor): ?>
                    <th scope="col">Autor</th>
                <?php endif; ?>
                <th scope="col">Abertura</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($tickets as $ticketRow): ?>
            <tr>
                <td>
                    <a class="ticket-title" href="<?= e(url('tickets/' . (int) $ticketRow['id'])) ?>">
                        <?= e($ticketRow['titulo']) ?>
                    </a>
                    <span class="ticket-id">#<?= e(str_pad((string) $ticketRow['id'], 4, '0', STR_PAD_LEFT)) ?></span>
                </td>
                <td><?= e(Ticket::categoryLabel((string) $ticketRow['categoria'])) ?></td>
                <td><span class="badge <?= e(Ticket::priorityClass((string) $ticketRow['prioridade'])) ?>"><?= e(Ticket::priorityLabel((string) $ticketRow['prioridade'])) ?></span></td>
                <td><span class="badge <?= e(Ticket::statusClass((string) $ticketRow['status'])) ?>"><?= e(Ticket::statusLabel((string) $ticketRow['status'])) ?></span></td>
                <?php if ($showAuthor): ?>
                    <td>
                        <span class="author-cell"><?= e($ticketRow['autor_nome'] ?? '—') ?></span>
                    </td>
                <?php endif; ?>
                <td class="nowrap muted"><?= e(format_datetime((string) $ticketRow['created_at'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
