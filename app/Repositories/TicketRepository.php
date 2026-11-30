<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Database;
use App\Models\Ticket;
use PDO;

final class TicketRepository
{
    public function findById(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT t.*, u.nome AS autor_nome, u.email AS autor_email
             FROM tickets t
             INNER JOIN users u ON u.id = t.user_id
             WHERE t.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $ticket = $stmt->fetch();

        return $ticket !== false ? $ticket : null;
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public function paginate(?int $userId, array $filters, int $page, int $perPage = 8): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        [$whereSql, $params] = $this->buildWhere($userId, $filters);

        $countStmt = Database::pdo()->prepare(
            'SELECT COUNT(*) FROM tickets t ' . $whereSql
        );
        $this->bind($countStmt, $params);
        $countStmt->execute();
        $total = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $sql = 'SELECT t.*, u.nome AS autor_nome, u.email AS autor_email
                FROM tickets t
                INNER JOIN users u ON u.id = t.user_id
                ' . $whereSql . '
                ORDER BY FIELD(t.status, \'pendente\', \'em_atendimento\', \'resolvido\'),
                         t.created_at DESC, t.id DESC
                LIMIT :limit OFFSET :offset';

        $stmt = Database::pdo()->prepare($sql);
        $this->bind($stmt, $params);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * @return array<string, int>
     */
    public function statusCounts(?int $userId = null): array
    {
        $sql = "SELECT
                    COUNT(*) AS total,
                    COALESCE(SUM(status = 'pendente'), 0) AS pendente,
                    COALESCE(SUM(status = 'em_atendimento'), 0) AS em_atendimento,
                    COALESCE(SUM(status = 'resolvido'), 0) AS resolvido
                FROM tickets";
        $params = [];

        if ($userId !== null) {
            $sql .= ' WHERE user_id = :user_id';
            $params[':user_id'] = $userId;
        }

        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch() ?: [];

        return [
            'total' => (int) ($row['total'] ?? 0),
            'pendente' => (int) ($row['pendente'] ?? 0),
            'em_atendimento' => (int) ($row['em_atendimento'] ?? 0),
            'resolvido' => (int) ($row['resolvido'] ?? 0),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recent(?int $userId, int $limit = 5): array
    {
        $limit = max(1, min(20, $limit));
        $sql = 'SELECT t.*, u.nome AS autor_nome
                FROM tickets t
                INNER JOIN users u ON u.id = t.user_id';
        $params = [];

        if ($userId !== null) {
            $sql .= ' WHERE t.user_id = :user_id';
            $params[':user_id'] = $userId;
        }

        $sql .= ' ORDER BY t.created_at DESC, t.id DESC LIMIT :limit';

        $stmt = Database::pdo()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_INT);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function create(int $userId, array $data): int
    {
        $stmt = Database::pdo()->prepare(
            "INSERT INTO tickets
                (user_id, titulo, descricao, categoria, prioridade, status)
             VALUES
                (:user_id, :titulo, :descricao, :categoria, :prioridade, 'pendente')"
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':titulo' => $data['titulo'],
            ':descricao' => $data['descricao'],
            ':categoria' => $data['categoria'],
            ':prioridade' => $data['prioridade'],
        ]);

        return (int) Database::pdo()->lastInsertId();
    }

    public function updatePendingOwned(int $ticketId, int $userId, array $data): bool
    {
        $stmt = Database::pdo()->prepare(
            "UPDATE tickets
             SET titulo = :titulo,
                 descricao = :descricao,
                 categoria = :categoria,
                 prioridade = :prioridade
             WHERE id = :id
               AND user_id = :user_id
               AND status = 'pendente'"
        );
        $stmt->execute([
            ':titulo' => $data['titulo'],
            ':descricao' => $data['descricao'],
            ':categoria' => $data['categoria'],
            ':prioridade' => $data['prioridade'],
            ':id' => $ticketId,
            ':user_id' => $userId,
        ]);

        if ($stmt->rowCount() > 0) {
            return true;
        }

        // rowCount pode ser 0 quando os valores enviados são idênticos.
        // Confirma que o registro ainda pertence ao usuário e está pendente.
        $check = Database::pdo()->prepare(
            "SELECT COUNT(*) FROM tickets
             WHERE id = :id AND user_id = :user_id AND status = 'pendente'"
        );
        $check->execute([':id' => $ticketId, ':user_id' => $userId]);

        return (int) $check->fetchColumn() === 1;
    }

    public function deletePendingOwned(int $ticketId, int $userId): bool
    {
        $stmt = Database::pdo()->prepare(
            "DELETE FROM tickets
             WHERE id = :id AND user_id = :user_id AND status = 'pendente'"
        );
        $stmt->execute([
            ':id' => $ticketId,
            ':user_id' => $userId,
        ]);

        return $stmt->rowCount() === 1;
    }

    public function deleteAny(int $ticketId): bool
    {
        $stmt = Database::pdo()->prepare('DELETE FROM tickets WHERE id = :id');
        $stmt->execute([':id' => $ticketId]);

        return $stmt->rowCount() === 1;
    }

    public function updateByAdmin(int $ticketId, string $status, ?string $response): bool
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE tickets
             SET status = :status, resposta = :resposta
             WHERE id = :id'
        );
        $stmt->execute([
            ':status' => $status,
            ':resposta' => $response,
            ':id' => $ticketId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function findPendingByUser(int $userId): ?array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT * FROM tickets
             WHERE user_id = :user_id AND status = 'pendente'
             ORDER BY id ASC LIMIT 1"
        );
        $stmt->execute([':user_id' => $userId]);
        $ticket = $stmt->fetch();

        return $ticket !== false ? $ticket : null;
    }

    public function findInProgressByUser(int $userId): ?array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT * FROM tickets
             WHERE user_id = :user_id AND status = 'em_atendimento'
             ORDER BY id ASC LIMIT 1"
        );
        $stmt->execute([':user_id' => $userId]);
        $ticket = $stmt->fetch();

        return $ticket !== false ? $ticket : null;
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildWhere(?int $userId, array $filters): array
    {
        $where = [];
        $params = [];

        if ($userId !== null) {
            $where[] = 't.user_id = :user_id';
            $params[':user_id'] = $userId;
        }

        $query = trim((string) ($filters['q'] ?? ''));
        if ($query !== '') {
            $where[] = '(t.titulo LIKE :search_title OR t.descricao LIKE :search_description)';
            $like = '%' . mb_substr($query, 0, 100) . '%';
            $params[':search_title'] = $like;
            $params[':search_description'] = $like;
        }

        if (isset(Ticket::STATUSES[$filters['status'] ?? ''])) {
            $where[] = 't.status = :status';
            $params[':status'] = $filters['status'];
        }

        if (isset(Ticket::PRIORITIES[$filters['priority'] ?? ''])) {
            $where[] = 't.prioridade = :priority';
            $params[':priority'] = $filters['priority'];
        }

        if (isset(Ticket::CATEGORIES[$filters['category'] ?? ''])) {
            $where[] = 't.categoria = :category';
            $params[':category'] = $filters['category'];
        }

        return [$where !== [] ? ' WHERE ' . implode(' AND ', $where) : '', $params];
    }

    private function bind(\PDOStatement $stmt, array $params): void
    {
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
    }
}
