<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Database;
use PDO;

final class UserRepository
{
    public function findByEmail(string $email): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT id, nome, email, password_hash, perfil, active, created_at
             FROM users
             WHERE email = :email
             LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        return $user !== false ? $user : null;
    }

    public function findById(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT id, nome, email, perfil, active, created_at
             FROM users
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();

        return $user !== false ? $user : null;
    }

    /**
     * O perfil nunca é recebido do formulário: o cadastro público cria
     * exclusivamente funcionários.
     */
    public function createEmployee(string $name, string $email, string $passwordHash): int
    {
        $stmt = Database::pdo()->prepare(
            "INSERT INTO users (nome, email, password_hash, perfil)
             VALUES (:nome, :email, :password_hash, 'funcionario')"
        );
        $stmt->execute([
            ':nome' => $name,
            ':email' => $email,
            ':password_hash' => $passwordHash,
        ]);

        return (int) Database::pdo()->lastInsertId();
    }

    public function updatePasswordHash(int $id, string $passwordHash): void
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE users SET password_hash = :password_hash WHERE id = :id'
        );
        $stmt->execute([
            ':password_hash' => $passwordHash,
            ':id' => $id,
        ]);
    }

    public function countAll(): int
    {
        return (int) Database::pdo()->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    public function countEmployees(): int
    {
        $stmt = Database::pdo()->prepare(
            "SELECT COUNT(*) FROM users WHERE perfil = 'funcionario'"
        );
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function countActiveAdmins(): int
    {
        $stmt = Database::pdo()->prepare(
            "SELECT COUNT(*) FROM users WHERE perfil = 'administrador' AND active = 1"
        );
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array<string, int>
     */
    public function stats(): array
    {
        $row = Database::pdo()->query(
            "SELECT
                COUNT(*) AS total,
                COALESCE(SUM(active = 1), 0) AS ativos,
                COALESCE(SUM(active = 0), 0) AS inativos,
                COALESCE(SUM(perfil = 'administrador'), 0) AS administradores,
                COALESCE(SUM(perfil = 'funcionario'), 0) AS funcionarios
             FROM users"
        )->fetch() ?: [];

        return [
            'total' => (int) ($row['total'] ?? 0),
            'ativos' => (int) ($row['ativos'] ?? 0),
            'inativos' => (int) ($row['inativos'] ?? 0),
            'administradores' => (int) ($row['administradores'] ?? 0),
            'funcionarios' => (int) ($row['funcionarios'] ?? 0),
        ];
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public function paginate(string $search, int $page, int $perPage = 10): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $search = mb_substr(trim($search), 0, 100);

        $where = '';
        $params = [];
        if ($search !== '') {
            $where = ' WHERE (u.nome LIKE :search_name OR u.email LIKE :search_email)';
            $like = '%' . $search . '%';
            $params[':search_name'] = $like;
            $params[':search_email'] = $like;
        }

        $countStmt = Database::pdo()->prepare('SELECT COUNT(*) FROM users u' . $where);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $stmt = Database::pdo()->prepare(
            'SELECT u.id, u.nome, u.email, u.perfil, u.active, u.created_at,
                    (SELECT COUNT(*) FROM tickets t WHERE t.user_id = u.id) AS tickets_count
             FROM users u' . $where . '
             ORDER BY u.active DESC,
                      FIELD(u.perfil, \'administrador\', \'funcionario\'),
                      u.nome ASC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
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

    public function setActive(int $id, bool $active): bool
    {
        $stmt = Database::pdo()->prepare(
            'UPDATE users SET active = :active WHERE id = :id'
        );
        $stmt->execute([
            ':active' => $active ? 1 : 0,
            ':id' => $id,
        ]);

        return $stmt->rowCount() === 1;
    }

    public function setRole(int $id, string $role): bool
    {
        if (!in_array($role, ['funcionario', 'administrador'], true)) {
            return false;
        }

        $stmt = Database::pdo()->prepare(
            'UPDATE users SET perfil = :perfil WHERE id = :id'
        );
        $stmt->execute([
            ':perfil' => $role,
            ':id' => $id,
        ]);

        return $stmt->rowCount() === 1;
    }

    public function deleteByEmail(string $email): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM users WHERE email = :email');
        $stmt->execute([':email' => $email]);
    }
}
