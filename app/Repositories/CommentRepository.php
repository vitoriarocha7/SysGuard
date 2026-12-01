<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Database;

final class CommentRepository
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function forTicket(int $ticketId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT c.id, c.ticket_id, c.user_id, c.body, c.created_at,
                    u.nome AS autor_nome, u.email AS autor_email, u.perfil AS autor_perfil
             FROM ticket_comments c
             LEFT JOIN users u ON u.id = c.user_id
             WHERE c.ticket_id = :ticket_id
             ORDER BY c.created_at ASC, c.id ASC'
        );
        $stmt->execute([':ticket_id' => $ticketId]);

        return $stmt->fetchAll();
    }

    public function create(int $ticketId, ?int $userId, string $body): int
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO ticket_comments (ticket_id, user_id, body)
             VALUES (:ticket_id, :user_id, :body)'
        );
        $stmt->execute([
            ':ticket_id' => $ticketId,
            ':user_id' => $userId,
            ':body' => $body,
        ]);

        return (int) Database::pdo()->lastInsertId();
    }

    public function countForTicket(int $ticketId): int
    {
        $stmt = Database::pdo()->prepare(
            'SELECT COUNT(*) FROM ticket_comments WHERE ticket_id = :ticket_id'
        );
        $stmt->execute([':ticket_id' => $ticketId]);

        return (int) $stmt->fetchColumn();
    }
}
