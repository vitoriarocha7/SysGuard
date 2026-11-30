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
            'SELECT id, nome, email, password_hash, perfil, created_at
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
            'SELECT id, nome, email, perfil, created_at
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

    public function deleteByEmail(string $email): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM users WHERE email = :email');
        $stmt->execute([':email' => $email]);
    }
}
