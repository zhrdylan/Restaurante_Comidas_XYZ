<?php
declare(strict_types=1);

namespace App\Router;

/**
 * Representación orientada a objetos de una respuesta HTTP
 */
class Response
{
    private int $statusCode;
    private string $body;
    /** @var array<string, string> */
    private array $headers;

    public function __construct(string $body = '', int $statusCode = 200, array $headers = [])
    {
        $this->body = $body;
        $this->statusCode = $statusCode;
        $this->headers = $headers;
    }

    /**
     * Crea una respuesta de tipo JSON.
     *
     * @param mixed $data Datos a serializar en JSON
     * @param int $statusCode Código de estado HTTP (por defecto 200)
     * @param array<string, string> $headers Cabeceras adicionales
     */
    public static function json(mixed $data, int $statusCode = 200, array $headers = []): self
    {
        $encoded = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $defaultHeaders = [
            'Content-Type' => 'application/json; charset=UTF-8'
        ];

        return new self(
            body: $encoded !== false ? $encoded : '{}',
            statusCode: $statusCode,
            headers: array_merge($defaultHeaders, $headers)
        );
    }

    /**
     * Crea una respuesta de tipo HTML.
     */
    public static function html(string $content, int $statusCode = 200, array $headers = []): self
    {
        $defaultHeaders = [
            'Content-Type' => 'text/html; charset=UTF-8'
        ];

        return new self(
            body: $content,
            statusCode: $statusCode,
            headers: array_merge($defaultHeaders, $headers)
        );
    }

    /**
     * Crea una respuesta de redirección HTTP.
     */
    public static function redirect(string $url, int $statusCode = 302): self
    {
        return new self(
            body: '',
            statusCode: $statusCode,
            headers: ['Location' => $url]
        );
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function withStatus(int $statusCode): self
    {
        $clone = clone $this;
        $clone->statusCode = $statusCode;
        return $clone;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function withBody(string $body): self
    {
        $clone = clone $this;
        $clone->body = $body;
        return $clone;
    }

    /**
     * @return array<string, string>
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function withHeader(string $name, string $value): self
    {
        $clone = clone $this;
        $clone->headers[$name] = $value;
        return $clone;
    }

    /**
     * Emite la respuesta HTTP hacia la salida estándar (headers y cuerpo).
     */
    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->statusCode);

            foreach ($this->headers as $name => $value) {
                header("{$name}: {$value}");
            }
        }

        echo $this->body;
    }
}
