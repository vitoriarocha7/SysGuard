<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Database;

final class LoginAttemptRepository
{
    public function isBlocked(string $email, string $ip, int $maxAttempts, int $windowMinutes): bool
    {
        $maxAttempts = max(1, $maxAttempts);
        $windowMinutes = max(1, $windowMinutes);

        // O intervalo é um inteiro validado e é interpolado para usar o relógio
        // do próprio banco, evitando divergência de fuso entre PHP e MySQL.
        $stmt = Database::pdo()->prepare(
            "SELECT COUNT(*)
             FROM login_attempts
             WHERE email = :email AND ip = :ip
               AND attempted_at >= DATE_SUB(NOW(), INTERVAL {$windowMinutes} MINUTE)"
        );
        $stmt->execute([
            ':email' => $email,
            ':ip' => $ip,
        ]);

        if ((int) $stmt->fetchColumn() >= $maxAttempts) {
            return true;
        }

        // Limite por IP mais alto evita bloqueio trivial de várias contas.
        $stmt = Database::pdo()->prepare(
            "SELECT COUNT(*)
             FROM login_attempts
             WHERE ip = :ip
               AND attempted_at >= DATE_SUB(NOW(), INTERVAL {$windowMinutes} MINUTE)"
        );
        $stmt->execute([
            ':ip' => $ip,
        ]);

        return (int) $stmt->fetchColumn() >= ($maxAttempts * 5);
    }

    public function record(string $email, string $ip): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO login_attempts (email, ip, attempted_at)
             VALUES (:email, :ip, NOW())'
        );
        $stmt->execute([
            ':email' => mb_substr($email, 0, 190),
            ':ip' => $ip,
        ]);

        Database::pdo()->exec(
            'DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 1 DAY)'
        );
    }

    public function clear(string $email, string $ip): void
    {
        $stmt = Database::pdo()->prepare(
            'DELETE FROM login_attempts WHERE email = :email AND ip = :ip'
        );
        $stmt->execute([
            ':email' => $email,
            ':ip' => $ip,
        ]);
    }

    public function clearAll(): void
    {
        Database::pdo()->exec('DELETE FROM login_attempts');
    }
}
