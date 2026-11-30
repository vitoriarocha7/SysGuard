<?php

declare(strict_types=1);

use App\Router;
use App\Support\HttpException;
use App\View;

require dirname(__DIR__) . '/app/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = $_GET['r'] ?? '/';
$path = is_string($path) ? $path : '/';

try {
    $routes = require BASE_PATH . '/app/routes.php';
    (new Router($routes))->dispatch($method, $path);
} catch (HttpException $exception) {
    $status = $exception->status();
    http_response_code($status);

    $defaultMessages = [
        403 => 'Acesso negado. Você não possui permissão para esta operação.',
        404 => 'Página ou registro não encontrado.',
        405 => 'Método não permitido.',
        419 => 'A sessão ou o token de segurança expirou. Atualize a página e tente novamente.',
    ];

    View::render('errors/error', [
        'pageTitle' => $status . ' | SysGuard',
        'code' => (string) $status,
        'message' => $exception->getMessage() !== ''
            ? $exception->getMessage()
            : ($defaultMessages[$status] ?? 'Não foi possível concluir a solicitação.'),
    ], 'minimal');
} catch (Throwable $exception) {
    error_log('Erro não tratado: ' . $exception->getMessage() . "\n" . $exception->getTraceAsString());
    http_response_code(500);

    View::render('errors/error', [
        'pageTitle' => 'Erro interno | SysGuard',
        'code' => '500',
        'message' => 'Ocorreu um erro interno. Tente novamente mais tarde.',
    ], 'minimal');
}
