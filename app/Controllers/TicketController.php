<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Models\Ticket;
use App\Repositories\CommentRepository;
use App\Repositories\TicketRepository;
use App\Support\Audit;
use App\View;

final class TicketController
{
    public function index(): void
    {
        $user = Auth::user();
        if ($user === null) {
            redirect('login');
        }

        $isAdmin = $user['perfil'] === 'administrador';
        $filters = $this->filters();
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $scope = $isAdmin ? null : (int) $user['id'];

        $result = (new TicketRepository())->paginate($scope, $filters, $page, 8);

        View::render('tickets/index', [
            'pageTitle' => ($isAdmin ? 'Todos os chamados' : 'Meus chamados') . ' | SysGuard',
            'user' => $user,
            'isAdmin' => $isAdmin,
            'filters' => $filters,
            'result' => $result,
        ]);
    }

    public function createForm(): void
    {
        View::render('tickets/create', [
            'pageTitle' => 'Novo chamado | SysGuard',
            'user' => Auth::user(),
            'form' => [
                'titulo' => '',
                'descricao' => '',
                'categoria' => 'hardware',
                'prioridade' => 'media',
            ],
            'errors' => [],
        ]);
    }

    public function store(): void
    {
        $user = Auth::user();
        if ($user === null) {
            redirect('login');
        }

        [$data, $errors] = $this->validateTicket($_POST);

        if ($errors !== []) {
            View::render('tickets/create', [
                'pageTitle' => 'Novo chamado | SysGuard',
                'user' => $user,
                'form' => $data,
                'errors' => $errors,
            ]);
            return;
        }

        $ticketId = (new TicketRepository())->create((int) $user['id'], $data);
        Audit::log('chamado_criado', 'chamado', $ticketId, 'status inicial pendente');
        flash('success', 'Chamado aberto com status Pendente.');

        redirect('tickets/' . $ticketId);
    }

    public function show(int $id): void
    {
        $ticket = $this->findOr404($id);
        $user = Auth::user();
        $this->authorizeView($ticket, $user);

        $this->renderShow($ticket, $user);
    }

    public function editForm(int $id): void
    {
        $ticket = $this->findOr404($id);
        $user = Auth::user();
        $this->authorizeEdit($ticket, $user);

        View::render('tickets/edit', [
            'pageTitle' => 'Editar chamado #' . $id . ' | SysGuard',
            'user' => $user,
            'ticket' => $ticket,
            'form' => [
                'titulo' => $ticket['titulo'],
                'descricao' => $ticket['descricao'],
                'categoria' => $ticket['categoria'],
                'prioridade' => $ticket['prioridade'],
            ],
            'errors' => [],
        ]);
    }

    public function update(int $id): void
    {
        $ticket = $this->findOr404($id);
        $user = Auth::user();
        $this->authorizeEdit($ticket, $user);

        [$data, $errors] = $this->validateTicket($_POST);

        if ($errors !== []) {
            View::render('tickets/edit', [
                'pageTitle' => 'Editar chamado #' . $id . ' | SysGuard',
                'user' => $user,
                'ticket' => $ticket,
                'form' => $data,
                'errors' => $errors,
            ]);
            return;
        }

        $updated = (new TicketRepository())->updatePendingOwned($id, (int) $user['id'], $data);
        if (!$updated) {
            flash('error', 'O chamado não pôde ser alterado. Verifique se ele continua pendente.');
            redirect('tickets/' . $id);
        }

        Audit::log('chamado_atualizado', 'chamado', $id);
        flash('success', 'Chamado atualizado com sucesso.');
        redirect('tickets/' . $id);
    }

    public function delete(int $id): void
    {
        $ticket = $this->findOr404($id);
        $user = Auth::user();
        $this->authorizeDelete($ticket, $user);

        $repository = new TicketRepository();
        $deleted = $user['perfil'] === 'administrador'
            ? $repository->deleteAny($id)
            : $repository->deletePendingOwned($id, (int) $user['id']);

        if (!$deleted) {
            flash('error', 'O chamado não pôde ser excluído. Ele pode ter sido alterado por outro usuário.');
            redirect('tickets/' . $id);
        }

        Audit::log('chamado_excluido', 'chamado', $id, 'status anterior: ' . $ticket['status']);
        flash('success', 'Chamado excluído.');
        redirect('tickets');
    }

    public function adminUpdate(int $id): void
    {
        // Segunda barreira, além do middleware da rota.
        if (!Auth::isAdmin()) {
            abort(403, 'Somente administradores podem alterar o atendimento.');
        }

        $ticket = $this->findOr404($id);
        $user = Auth::user();

        $status = (string) ($_POST['status'] ?? '');
        $response = trim((string) ($_POST['resposta'] ?? ''));
        $errors = [];

        if (!array_key_exists($status, Ticket::STATUSES)) {
            $errors['status'] = 'Status inválido.';
        } elseif (!Ticket::canTransition((string) $ticket['status'], $status)) {
            $errors['status'] = 'Transição de status não permitida. O fluxo é Pendente → Em atendimento → Resolvido.';
        }

        if (mb_strlen($response) > 5000) {
            $errors['resposta'] = 'A resposta deve ter no máximo 5.000 caracteres.';
        }

        if ($errors !== []) {
            http_response_code(422);
            $this->renderShow($ticket, $user, $errors, $status, $response);
            return;
        }

        (new TicketRepository())->updateByAdmin(
            $id,
            $status,
            $response !== '' ? $response : null
        );

        Audit::log(
            'chamado_atendimento',
            'chamado',
            $id,
            'status ' . $ticket['status'] . ' -> ' . $status
        );
        flash('success', 'Atendimento do chamado atualizado.');

        redirect('tickets/' . $id);
    }

    public function addComment(int $id): void
    {
        $ticket = $this->findOr404($id);
        $user = Auth::user();
        if ($user === null) {
            redirect('login');
        }

        $this->authorizeView($ticket, $user);

        $body = trim((string) ($_POST['comentario'] ?? ''));
        $error = null;

        if ($body === '') {
            $error = 'Escreva um comentário antes de enviar.';
        } elseif (mb_strlen($body) > 2000) {
            $error = 'O comentário deve ter no máximo 2.000 caracteres.';
        }

        if ($error !== null) {
            http_response_code(422);
            $this->renderShow($ticket, $user, [], null, null, $error, $body);
            return;
        }

        $commentId = (new CommentRepository())->create((int) $ticket['id'], (int) $user['id'], $body);
        Audit::log('comentario_adicionado', 'chamado', (int) $ticket['id'], 'comentário #' . $commentId);
        flash('success', 'Comentário publicado no histórico.');
        redirect('tickets/' . $id);
    }

    private function renderShow(
        array $ticket,
        array $user,
        array $errors = [],
        ?string $postedStatus = null,
        ?string $postedResponse = null,
        ?string $commentError = null,
        string $commentBody = ''
    ): void {
        $isAdmin = $user['perfil'] === 'administrador';
        $isOwner = (int) $ticket['user_id'] === (int) $user['id'];
        $isPending = $ticket['status'] === 'pendente';

        View::render('tickets/show', [
            'pageTitle' => 'Chamado #' . $ticket['id'] . ' | SysGuard',
            'user' => $user,
            'ticket' => $ticket,
            'isAdmin' => $isAdmin,
            'canEdit' => $isOwner && $isPending,
            'canDelete' => $isAdmin || ($isOwner && $isPending),
            'statusOptions' => Ticket::allowedStatusOptions((string) $ticket['status']),
            'formStatus' => $postedStatus ?? $ticket['status'],
            'formResponse' => $postedResponse ?? (string) ($ticket['resposta'] ?? ''),
            'errors' => $errors,
            'comments' => (new CommentRepository())->forTicket((int) $ticket['id']),
            'commentError' => $commentError,
            'commentBody' => $commentBody,
        ]);
    }

    private function findOr404(int $id): array
    {
        $ticket = (new TicketRepository())->findById($id);
        if ($ticket === null) {
            abort(404, 'Chamado não encontrado.');
        }

        return $ticket;
    }

    private function authorizeView(array $ticket, ?array $user): void
    {
        if ($user === null) {
            redirect('login');
        }

        if ($user['perfil'] === 'administrador') {
            return;
        }

        if ((int) $ticket['user_id'] !== (int) $user['id']) {
            abort(403, 'Você só pode acessar os seus próprios chamados.');
        }
    }

    private function authorizeEdit(array $ticket, ?array $user): void
    {
        if ($user === null) {
            redirect('login');
        }

        if ((int) $ticket['user_id'] !== (int) $user['id']) {
            abort(403, 'Você só pode editar os seus próprios chamados.');
        }

        if ($ticket['status'] !== 'pendente') {
            abort(403, 'Somente chamados pendentes podem ser editados.');
        }
    }

    private function authorizeDelete(array $ticket, ?array $user): void
    {
        if ($user === null) {
            redirect('login');
        }

        if ($user['perfil'] === 'administrador') {
            return;
        }

        if ((int) $ticket['user_id'] !== (int) $user['id']) {
            abort(403, 'Você só pode excluir os seus próprios chamados.');
        }

        if ($ticket['status'] !== 'pendente') {
            abort(403, 'Somente chamados pendentes podem ser excluídos por funcionários.');
        }
    }

    /**
     * @return array{0: array<string, string>, 1: array<string, string>}
     */
    private function validateTicket(array $input): array
    {
        $data = [
            'titulo' => trim((string) ($input['titulo'] ?? '')),
            'descricao' => trim((string) ($input['descricao'] ?? '')),
            'categoria' => (string) ($input['categoria'] ?? ''),
            'prioridade' => (string) ($input['prioridade'] ?? ''),
        ];
        $errors = [];

        if (mb_strlen($data['titulo']) < 5) {
            $errors['titulo'] = 'O título deve ter pelo menos 5 caracteres.';
        } elseif (mb_strlen($data['titulo']) > 120) {
            $errors['titulo'] = 'O título deve ter no máximo 120 caracteres.';
        }

        if (mb_strlen($data['descricao']) < 10) {
            $errors['descricao'] = 'A descrição deve ter pelo menos 10 caracteres.';
        } elseif (mb_strlen($data['descricao']) > 5000) {
            $errors['descricao'] = 'A descrição deve ter no máximo 5.000 caracteres.';
        }

        if (!array_key_exists($data['categoria'], Ticket::CATEGORIES)) {
            $errors['categoria'] = 'Categoria inválida.';
        }

        if (!array_key_exists($data['prioridade'], Ticket::PRIORITIES)) {
            $errors['prioridade'] = 'Prioridade inválida.';
        }

        return [$data, $errors];
    }

    /**
     * @return array{q: string, status: string, priority: string, category: string}
     */
    private function filters(): array
    {
        $status = (string) ($_GET['status'] ?? '');
        $priority = (string) ($_GET['priority'] ?? '');
        $category = (string) ($_GET['category'] ?? '');

        return [
            'q' => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100),
            'status' => array_key_exists($status, Ticket::STATUSES) ? $status : '',
            'priority' => array_key_exists($priority, Ticket::PRIORITIES) ? $priority : '',
            'category' => array_key_exists($category, Ticket::CATEGORIES) ? $category : '',
        ];
    }
}
