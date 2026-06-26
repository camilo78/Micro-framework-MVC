<?php

declare(strict_types=1);

namespace Core;

use Closure;

/**
 * Router HTTP con placeholders {param} y cadena de middleware pre-handler.
 *
 * El middleware es el punto donde se conectará la autenticación y la
 * autorización por roles (AuthMiddleware, verificaciones de permisos).
 * Un middleware que devuelva un Response cortocircuita la cadena.
 * La autenticación NO está implementada en v1.
 */
final class Router
{
    /**
     * @var array<int, array{
     *     method: string,
     *     regex: string,
     *     params: string[],
     *     handler: array|Closure,
     *     middleware: array<int, callable|string>
     * }>
     */
    private array $routes = [];

    public function get(string $pattern, array|callable $handler, array $middleware = []): void
    {
        $this->add('GET', $pattern, $handler, $middleware);
    }

    public function post(string $pattern, array|callable $handler, array $middleware = []): void
    {
        $this->add('POST', $pattern, $handler, $middleware);
    }

    public function put(string $pattern, array|callable $handler, array $middleware = []): void
    {
        $this->add('PUT', $pattern, $handler, $middleware);
    }

    public function patch(string $pattern, array|callable $handler, array $middleware = []): void
    {
        $this->add('PATCH', $pattern, $handler, $middleware);
    }

    public function delete(string $pattern, array|callable $handler, array $middleware = []): void
    {
        $this->add('DELETE', $pattern, $handler, $middleware);
    }

    private function add(string $method, string $pattern, array|callable $handler, array $middleware): void
    {
        $params = [];

        // Convertir segmentos {param} en grupos de regex nombrados.
        $regex = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
            static function (array $m) use (&$params): string {
                $params[] = $m[1];

                return '([^/]+)';
            },
            $pattern
        );

        $regex = '#^' . $regex . '$#';

        $this->routes[] = [
            'method'     => $method,
            'regex'      => $regex,
            'params'     => $params,
            'handler'    => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(Request $request): Response
    {
        $uri = $request->uri();
        $method = $request->method();

        $pathMatched = false;

        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $uri, $matches) !== 1) {
                continue;
            }

            $pathMatched = true;

            if ($route['method'] !== $method) {
                continue;
            }

            array_shift($matches); // descartar la coincidencia completa

            // Los parámetros de ruta llegan como strings; se castean a int
            // los puramente numéricos para que los controladores puedan
            // declarar `int $id` bajo strict_types.
            $args = array_map(
                static fn (string $value): int|string => ctype_digit($value) ? (int) $value : $value,
                array_values($matches)
            );

            // Ejecutar la cadena de middleware; un Response cortocircuita.
            foreach ($route['middleware'] as $middleware) {
                $result = $this->runMiddleware($middleware, $request);
                if ($result instanceof Response) {
                    return $result;
                }
            }

            return $this->runHandler($route['handler'], $request, $args);
        }

        if ($pathMatched) {
            return (new Response())
                ->status(405)
                ->body('405 Método no permitido');
        }

        return (new Response())
            ->status(404)
            ->body('404 No encontrado');
    }

    private function runMiddleware(callable|string $middleware, Request $request): ?Response
    {
        if (is_string($middleware)) {
            /** @var object $instance */
            $instance = new $middleware();
            $result = $instance->handle($request);
        } else {
            $result = $middleware($request);
        }

        return $result instanceof Response ? $result : null;
    }

    private function runHandler(array|Closure $handler, Request $request, array $args): Response
    {
        if ($handler instanceof Closure) {
            $result = $handler($request, ...$args);

            return $this->toResponse($result);
        }

        [$class, $method] = $handler;
        /** @var object $controller */
        $controller = new $class();

        // Se pasa el Request primero si el método lo declara; si no,
        // solo se reenvían los parámetros de ruta.
        $result = $this->invokeController($controller, $method, $request, $args);

        return $this->toResponse($result);
    }

    private function invokeController(object $controller, string $method, Request $request, array $args): mixed
    {
        $reflection = new \ReflectionMethod($controller, $method);
        $params = $reflection->getParameters();

        if ($params !== []) {
            $firstType = $params[0]->getType();
            if ($firstType instanceof \ReflectionNamedType && $firstType->getName() === Request::class) {
                return $controller->{$method}($request, ...$args);
            }
        }

        return $controller->{$method}(...$args);
    }

    private function toResponse(mixed $result): Response
    {
        if ($result instanceof Response) {
            return $result;
        }

        if (is_string($result)) {
            return (new Response())->body($result);
        }

        if (is_array($result)) {
            return (new Response())->json($result);
        }

        return new Response();
    }
}
