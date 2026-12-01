<?php

declare(strict_types=1);

namespace App;

use App\Repositories\UserRepository;
use App\Support\Audit;
use App\Support\Flash;
use App\Support\Security;

final class Auth
{
    private static ?array $user = null;
    private static bool $resolved = false;

    public static function user(): ?array
    {
        if (self::$resolved) {
            return self::$user;
        }

        self::$resolved = true;
        $userId = $_SESSION['user_id'] ?? null;

        if (!is_int($userId) && !ctype_digit((string) $userId)) {
            return null;
        }

        $user = (new UserRepository())->findById((int) $userId);
        if ($user === null || (int) ($user['active'] ?? 1) !== 1) {
            Security::destroySession();
            return null;
        }

        self::$user = $user;

        return self::$user;
    }

    public static function id(): ?int
    {
        $user = self::user();

        return $user !== null ? (int) $user['id'] : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['perfil'] ?? null) === 'administrador';
    }

    public static function login(array $user): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new \RuntimeException('Não foi possível iniciar a sessão.');
        }

        session_regenerate_id(true);

        $now = time();
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['created_at'] = $now;
        $_SESSION['last_activity'] = $now;

        self::$user = [
            'id' => (int) $user['id'],
            'nome' => (string) $user['nome'],
            'email' => (string) $user['email'],
            'perfil' => (string) $user['perfil'],
            'created_at' => $user['created_at'] ?? null,
        ];
        self::$resolved = true;
    }

    public static function logout(bool $audit = true): void
    {
        if ($audit && self::check()) {
            Audit::log('logout', 'sessao');
        }

        self::$user = null;
        self::$resolved = true;
        Security::destroySession();
    }

    public static function requireAuth(): void
    {
        if (!self::check()) {
            Flash::add('warning', 'Faça login para acessar esta área.');
            redirect('login');
        }
    }

    public static function requireGuest(): void
    {
        $user = self::user();
        if ($user === null) {
            return;
        }

        redirect($user['perfil'] === 'administrador' ? 'admin' : 'dashboard');
    }

    public static function requireAdmin(): void
    {
        self::requireAuth();

        if (!self::isAdmin()) {
            abort(403, 'Você não tem permissão para acessar esta área.');
        }
    }
}
