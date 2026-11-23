<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule;

use RuntimeException;
use Throwable;

final class UsernameTaken extends RuntimeException
{
    public function __construct(string $username, ?Throwable $previous = null)
    {
        parent::__construct(sprintf('Username "%s" is already taken.', $username), 0, $previous);
    }
}
