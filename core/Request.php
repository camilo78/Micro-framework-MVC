<?php

declare(strict_types=1);

namespace Core;

/**
 * Encapsula la petición HTTP entrante: $_GET, $_POST, $_SERVER y el cuerpo
 * JSON crudo de php://input.
 */
final class Request
{
    /** @var array<string, mixed> */
    private array $query;

    /** @var array<string, mixed> */
    private array $post;

    /** @var array<string, mixed> */
    private array $server;

    /** @var array<string, mixed> */
    private array $json;

    private function __construct(array $query, array $post, array $server, array $json)
    {
        $this->query = $query;
        $this->post = $post;
        $this->server = $server;
        $this->json = $json;
    }

    public static function capture(): self
    {
        $json = [];
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (is_string($contentType) && str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            if ($raw !== false && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $json = $decoded;
                }
            }
        }

        return new self($_GET, $_POST, $_SERVER, $json);
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->json[$key] ?? $this->post[$key] ?? $this->query[$key] ?? $default;
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return array_merge($this->query, $this->post, $this->json);
    }

    public function method(): string
    {
        $method = strtoupper((string) ($this->server['REQUEST_METHOD'] ?? 'GET'));

        // Soporte de spoofing de método via _method en formularios POST.
        if ($method === 'POST') {
            $spoofed = $this->post['_method'] ?? null;
            if (is_string($spoofed) && $spoofed !== '') {
                $method = strtoupper($spoofed);
            }
        }

        return $method;
    }

    public function uri(): string
    {
        $uri = (string) ($this->server['REQUEST_URI'] ?? '/');
        $path = parse_url($uri, PHP_URL_PATH);
        $path = is_string($path) ? $path : '/';
        $path = rawurldecode($path);

        // Normalizar: quitar barra final excepto en la raíz.
        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
        }

        return $path === '' ? '/' : $path;
    }

    /**
     * IP del cliente. Usa REMOTE_ADDR (no confía en cabeceras proxy, que son
     * falsificables); detrás de un proxy de confianza habría que mapear
     * X-Forwarded-For explícitamente.
     */
    public function ip(): string
    {
        $ip = $this->server['REMOTE_ADDR'] ?? '';

        return is_string($ip) && $ip !== '' ? $ip : '0.0.0.0';
    }

    public function isJson(): bool
    {
        $contentType = $this->server['CONTENT_TYPE'] ?? '';

        return is_string($contentType) && str_contains($contentType, 'application/json');
    }

    public function header(string $key): ?string
    {
        $normalized = 'HTTP_' . strtoupper(str_replace('-', '_', $key));

        $value = $this->server[$normalized] ?? null;

        return is_string($value) ? $value : null;
    }

    /**
     * Compara el token CSRF del formulario/header con el de la sesión.
     * Usa hash_equals para evitar ataques de temporización.
     */
    public function verifyCsrf(): bool
    {
        $sessionToken = Session::get('_csrf_token');

        if (!is_string($sessionToken) || $sessionToken === '') {
            return false;
        }

        $provided = $this->input('_csrf_token');

        if (!is_string($provided) || $provided === '') {
            $provided = $this->header('X-CSRF-Token');
        }

        if (!is_string($provided) || $provided === '') {
            return false;
        }

        return hash_equals($sessionToken, $provided);
    }
}
