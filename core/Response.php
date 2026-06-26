<?php

declare(strict_types=1);

namespace Core;

/**
 * Constructor de respuesta HTTP encadenable. Se llama a status/header/body
 * en cadena y luego send() emite las cabeceras y el cuerpo.
 */
final class Response
{
    private int $statusCode = 200;

    /** @var array<string, string> */
    private array $headers = [];

    private string $content = '';

    public function status(int $code): self
    {
        $this->statusCode = $code;

        return $this;
    }

    public function header(string $k, string $v): self
    {
        $this->headers[$k] = $v;

        return $this;
    }

    public function body(string $s): self
    {
        $this->content = $s;

        return $this;
    }

    public function json(mixed $data, int $code = 200): self
    {
        $this->statusCode = $code;
        $this->headers['Content-Type'] = 'application/json; charset=utf-8';
        $this->content = json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        ) ?: '{}';

        return $this;
    }

    public function redirect(string $url): self
    {
        $this->statusCode = 302;
        $this->headers['Location'] = $url;
        $this->content = '';

        return $this;
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->statusCode);

            foreach ($this->headers as $name => $value) {
                header($name . ': ' . $value, true);
            }
        }

        echo $this->content;
    }
}
