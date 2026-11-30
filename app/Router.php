<?php

declare(strict_types=1);

namespace App;

use App\Support\HttpException;

final class Router
{
    public function __construct(private readonly array $routes)
    {
    }

    public function dispatch(string $method, string $path): void
    {
        $method = strtoupper($method);
        $path = '/' . trim($path, '/');
        if ($path === '//') {
            $path = '/';
        }

        $methodMismatch = false;

        foreach ($this->routes as $route) {
            [$routeMethod, $routePath, $handler, $middleware] = $route + [null, null, null, []];
            [$regex, $parameterNames] = $this->compile($routePath);

            if (!preg_match($regex, $path, $matches)) {
                continue;
            }

            if (strtoupper((string) $routeMethod) !== $method) {
                $methodMismatch = true;
                continue;
            }

            if ($method === 'POST') {
                Csrf::validateOrFail();
            }

            $this->runMiddleware($middleware ?? []);

            $parameters = [];
            foreach ($parameterNames as $name) {
                $parameters[] = (int) $matches[$name];
            }

            [$class, $action] = $handler;
            if (!class_exists($class) || !method_exists($class, $action)) {
                throw new \RuntimeException('Rota inválida: ' . $routePath);
            }

            $controller = new $class();
            $controller->{$action}(...$parameters);

            return;
        }

        if ($methodMismatch) {
            abort(405, 'Método HTTP não permitido para esta rota.');
        }

        abort(404, 'Página não encontrada.');
    }

    /**
     * @return array{0: string, 1: array<int, string>}
     */
    private function compile(string $path): array
    {
        $normalized = '/' . trim($path, '/');
        if ($normalized === '//') {
            $normalized = '/';
        }

        $segments = $normalized === '/' ? [] : explode('/', ltrim($normalized, '/'));
        $regexParts = [];
        $parameterNames = [];

        foreach ($segments as $segment) {
            if (preg_match('/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/', $segment, $match)) {
                $parameterNames[] = $match[1];
                $regexParts[] = '(?P<' . $match[1] . '>[0-9]+)';
                continue;
            }

            $regexParts[] = preg_quote($segment, '#');
        }

        return ['#^/' . implode('/', $regexParts) . '$#', $parameterNames];
    }

    private function runMiddleware(array $middleware): void
    {
        foreach ($middleware as $item) {
            match ($item) {
                'auth' => Auth::requireAuth(),
                'guest' => Auth::requireGuest(),
                'admin' => Auth::requireAdmin(),
                default => throw new HttpException(500, 'Middleware desconhecido.'),
            };
        }
    }
}
