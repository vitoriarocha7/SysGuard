<?php

declare(strict_types=1);

namespace App\Support;

final class Security
{
    public static function bootSession(array $config): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $session = $config['session'] ?? [];
        $isHttps = self::isHttps();

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        ini_set('session.cookie_secure', $isHttps ? '1' : '0');
        ini_set('session.sid_length', '48');
        ini_set('session.sid_bits_per_character', '6');
        ini_set('session.gc_maxlifetime', (string) max(1, (int) ($session['idle_timeout'] ?? 1800)));

        session_name((string) ($session['name'] ?? 'chamados_session'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();

        $now = time();
        $idleTimeout = max(60, (int) ($session['idle_timeout'] ?? 1800));
        $absoluteTimeout = max($idleTimeout, (int) ($session['absolute_timeout'] ?? 28800));

        if (isset($_SESSION['user_id'])) {
            $lastActivity = (int) ($_SESSION['last_activity'] ?? 0);
            $createdAt = (int) ($_SESSION['created_at'] ?? 0);
            $expired = ($lastActivity > 0 && ($now - $lastActivity) > $idleTimeout)
                || ($createdAt > 0 && ($now - $createdAt) > $absoluteTimeout);

            if ($expired) {
                $_SESSION = [];
                session_regenerate_id(true);
                Flash::add('warning', 'Sua sessão expirou por inatividade. Entre novamente.');
            } else {
                $_SESSION['last_activity'] = $now;
            }
        }
    }

    public static function sendHeaders(): void
    {
        if (headers_sent()) {
            return;
        }

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header('Cache-Control: no-store, private, max-age=0');
        header('Pragma: no-cache');
        header(
            "Content-Security-Policy: default-src 'self'; " .
            "script-src 'self'; " .
            "style-src 'self'; " .
            "img-src 'self' data:; " .
            "font-src 'self'; " .
            "connect-src 'self'; " .
            "object-src 'none'; " .
            "base-uri 'self'; " .
            "form-action 'self'; " .
            "frame-ancestors 'none'"
        );

        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    public static function isHttps(): bool
    {
        return isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off';
    }

    public static function clientIp(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        if (!is_string($ip) || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return '0.0.0.0';
        }

        return substr($ip, 0, 45);
    }

    public static function userAgent(): string
    {
        $agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

        return is_string($agent) ? mb_substr($agent, 0, 255) : '';
    }

    public static function destroySession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'] ?: '/',
                'domain' => $params['domain'] ?: '',
                'secure' => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => $params['samesite'] ?: 'Lax',
            ]);
        }

        session_destroy();
    }
}
