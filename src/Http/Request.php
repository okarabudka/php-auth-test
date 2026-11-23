<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Http;

final readonly class Request
{
    public const string CSRF_FIELD = 'csrf_token';

    /**
     * @param array<mixed> $params
     */
    public function __construct(
        public string $method,
        private array $params,
        private string $csrfHeader = '',
        public string $clientIp = '',
    ) {}

    public static function fromGlobals(): self
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        $csrfHeader = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        // REMOTE_ADDR only: X-Forwarded-For is client-controlled unless a trusted proxy sets it.
        $clientIp = $_SERVER['REMOTE_ADDR'] ?? '';

        return new self(
            is_string($method) ? $method : 'GET',
            $_POST,
            is_string($csrfHeader) ? $csrfHeader : '',
            is_string($clientIp) ? $clientIp : '',
        );
    }

    public static function isHttps(): bool
    {
        $https = $_SERVER['HTTPS'] ?? '';

        return is_string($https) && $https !== '' && strtolower($https) !== 'off';
    }

    /**
     * Ajax requests send the token as the X-CSRF-Token header, plain form posts as a hidden field.
     */
    public function csrfToken(): string
    {
        return $this->csrfHeader !== '' ? $this->csrfHeader : $this->string(self::CSRF_FIELD);
    }

    public function string(string $name): string
    {
        return trim($this->password($name));
    }

    /**
     * Untrimmed: spaces are a valid part of a password.
     */
    public function password(string $name): string
    {
        $value = $this->params[$name] ?? '';

        return is_string($value) ? $value : '';
    }
}
