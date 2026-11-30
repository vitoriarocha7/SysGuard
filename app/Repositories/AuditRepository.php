<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Database;

final class AuditRepository
{
    public function create(array $data): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO audit_logs
                (user_id, action, entity, entity_id, details, ip, user_agent)
             VALUES
                (:user_id, :action, :entity, :entity_id, :details, :ip, :user_agent)'
        );
        $stmt->execute([
            ':user_id' => $data['user_id'] ?? null,
            ':action' => $data['action'],
            ':entity' => $data['entity'] ?? null,
            ':entity_id' => $data['entity_id'] ?? null,
            ':details' => $data['details'] ?? null,
            ':ip' => $data['ip'] ?? '0.0.0.0',
            ':user_agent' => $data['user_agent'] ?? '',
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recent(int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));
        $stmt = Database::pdo()->prepare(
            'SELECT a.*, u.nome AS usuario_nome
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.id DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
