<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Http;

final readonly class Request
{
    /**
     * @param array<mixed> $params
     */
    public function __construct(
        public string $method,
        private array $params,
    ) {}

    public static function fromGlobals(): self
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        return new self(is_string($method) ? $method : 'GET', $_POST);
    }

    public static function isHttps(): bool
    {
        $https = $_SERVER['HTTPS'] ?? '';

        return is_string($https) && $https !== '' && strtolower($https) !== 'off';
    }

    public function string(string $name): string
    {
        $value = $this->params[$name] ?? '';

        return is_string($value) ? trim($value) : '';
    }
}
