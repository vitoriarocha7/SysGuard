<?php

declare(strict_types=1);

use App\Csrf;
use App\Support\Flash;
use App\Support\HttpException;

function config(?string $key = null, mixed $default = null): mixed
{
    $config = $GLOBALS['config'] ?? [];

    if ($key === null || $key === '') {
        return $config;
    }

    $value = $config;
    foreach (explode('.', $key) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }

    return $value;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/', array $query = []): string
{
    $base = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $params = ['r' => $path];
    unset($query['r']);

    foreach ($query as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        }
    }

    $params = array_merge($params, $query);

    return $base . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
}

function redirect(string $path, array $query = [], int $status = 303): never
{
    $location = url($path, $query);
    header('Location: ' . $location, true, $status);
    exit;
}

function abort(int $status, string $message = ''): never
{
    throw new HttpException($status, $message);
}

function flash(string $type, string $message): void
{
    Flash::add($type, $message);
}

function csrf_field(): string
{
    return Csrf::field();
}

function format_datetime(?string $value): string
{
    if ($value === null || $value === '') {
        return '—';
    }

    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return '—';
    }

    return date('d/m/Y H:i', $timestamp);
}

function user_initials(?string $name): string
{
    $name = trim((string) $name);
    if ($name === '') {
        return '?';
    }

    $parts = preg_split('/\s+/u', $name) ?: [];
    $parts = array_values(array_filter($parts, static fn (string $part): bool => $part !== ''));

    if (count($parts) === 1) {
        return mb_strtoupper(mb_substr($parts[0], 0, 1));
    }

    return mb_strtoupper(
        mb_substr($parts[0], 0, 1) . mb_substr($parts[count($parts) - 1], 0, 1)
    );
}

function current_route(): string
{
    $route = $_GET['r'] ?? '/';

    return is_string($route) ? $route : '/';
}

function is_route(string $route): bool
{
    return current_route() === $route;
}

function field_error(array $errors, string $key): string
{
    if (!isset($errors[$key])) {
        return '';
    }

    return '<p class="field-error" id="error-' . e($key) . '">' . e($errors[$key]) . '</p>';
}

function invalid_class(array $errors, string $key): string
{
    return isset($errors[$key]) ? ' has-error' : '';
}

function role_label(string $role): string
{
    return $role === 'administrador' ? 'Administrador' : 'Funcionário';
}

function audit_action_label(string $action): string
{
    return match ($action) {
        'login' => 'Login realizado',
        'login_falhou' => 'Login inválido',
        'login_bloqueado' => 'Login bloqueado',
        'logout' => 'Logout',
        'cadastro' => 'Novo cadastro',
        'chamado_criado' => 'Chamado aberto',
        'chamado_atualizado' => 'Chamado atualizado',
        'chamado_excluido' => 'Chamado excluído',
        'chamado_atendimento' => 'Atendimento atualizado',
        'comentario_adicionado' => 'Comentário publicado',
        'usuario_ativado' => 'Usuário reativado',
        'usuario_desativado' => 'Usuário desativado',
        'usuario_perfil_alterado' => 'Perfil de usuário alterado',
        default => ucfirst(str_replace('_', ' ', $action)),
    };
}
