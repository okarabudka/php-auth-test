<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Http;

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

    public static function ok(string $message, string $redirect): self
    {
        return new self(['status' => 'ok', 'code' => null, 'message' => $message, 'data' => ['redirect' => $redirect]]);
    }

    /**
     * @param array<string, string> $headers
     */
    public static function error(string $field, string $message, int $status = 200, array $headers = []): self
    {
        return new self(['status' => 'err', 'code' => $field, 'message' => $message, 'data' => null], $status, $headers);
    }

    public function send(): void
    {
        http_response_code($this->status);
        header('Content-Type: application/json; charset=UTF-8');
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }
        echo json_encode($this->body, JSON_THROW_ON_ERROR);
    }
}
