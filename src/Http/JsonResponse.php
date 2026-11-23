<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Http;

/**
 * Success: {"status": "ok", "message", "redirect"}. Error: {"status": "error", "message", "errors": {field: message}}.
 */
final readonly class JsonResponse
{
    /**
     * @param array<string, mixed>  $body
     * @param array<string, string> $headers
     */
    public function __construct(
        public array $body,
        public int $status = 200,
        public array $headers = [],
    ) {}

    public static function ok(string $message, string $redirect, int $status = 200): self
    {
        return new self(['status' => 'ok', 'message' => $message, 'redirect' => $redirect], $status);
    }

    /**
     * @param array<string, string> $errors  field name => message
     * @param array<string, string> $headers
     */
    public static function error(int $status, string $message, array $errors = [], array $headers = []): self
    {
        return new self(['status' => 'error', 'message' => $message, 'errors' => $errors], $status, $headers);
    }

    public function send(): void
    {
        http_response_code($this->status);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }
        // FORCE_OBJECT keeps an empty error list as {}, the same type as a filled one.
        echo json_encode($this->body, JSON_THROW_ON_ERROR | JSON_FORCE_OBJECT);
    }
}
