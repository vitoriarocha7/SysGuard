<?php

declare(strict_types=1);

use App\Support\Env;

return [
    'app' => [
        'name' => 'SysGuard',
        'env' => Env::get('APP_ENV', 'production'),
        'debug' => Env::bool('APP_DEBUG', false),
        'timezone' => Env::get('APP_TIMEZONE', 'America/Sao_Paulo'),
    ],
    'db' => [
        'host' => Env::get('DB_HOST', '127.0.0.1'),
        'port' => Env::int('DB_PORT', 3306),
        'name' => Env::get('DB_NAME', 'chamados_db'),
        'user' => Env::get('DB_USER', 'root'),
        'password' => Env::get('DB_PASSWORD', ''),
        'charset' => 'utf8mb4',
    ],
    'session' => [
        'name' => Env::get('SESSION_NAME', 'chamados_session'),
        'idle_timeout' => Env::int('SESSION_IDLE_TIMEOUT', 1800),
        'absolute_timeout' => Env::int('SESSION_ABSOLUTE_TIMEOUT', 28800),
    ],
    'security' => [
        'login_max_attempts' => Env::int('LOGIN_MAX_ATTEMPTS', 5),
        'login_window_minutes' => Env::int('LOGIN_WINDOW_MINUTES', 15),
        'password_min_length' => 8,
        // bcrypt considera no máximo 72 bytes; rejeitamos entradas maiores.
        'password_max_bytes' => 72,
        // Hash descartável para manter custo semelhante quando o e-mail não existe.
        'dummy_password_hash' => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.',
    ],
];
