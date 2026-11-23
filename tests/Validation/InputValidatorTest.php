<?php

declare(strict_types=1);

namespace Okarabudka\AuthModule\Tests\Validation;

use Okarabudka\AuthModule\Validation\InputValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InputValidatorTest extends TestCase
{
    public function testValidRegistrationHasNoErrors(): void
    {
        self::assertSame([], (new InputValidator())->registration('alice.smith-1', 'secret-password', 'secret-password'));
    }

    /**
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function invalidRegistrations(): iterable
    {
        yield 'empty username' => ['', 'secret-password', 'secret-password', 'username'];
        yield 'too short username' => ['al', 'secret-password', 'secret-password', 'username'];
        yield 'too long username' => [str_repeat('a', 33), 'secret-password', 'secret-password', 'username'];
        yield 'markup in username' => ['<b>alice</b>', 'secret-password', 'secret-password', 'username'];
        yield 'empty password' => ['alice', '', '', 'password1'];
        yield 'too short password' => ['alice', 'short', 'short', 'password1'];
        yield 'too long password' => ['alice', str_repeat('a', 1025), str_repeat('a', 1025), 'password1'];
        yield 'confirmation differs' => ['alice', 'secret-password', 'secret-passwort', 'password2'];
    }

    #[DataProvider('invalidRegistrations')]
    public function testInvalidRegistrationNamesTheField(string $username, string $password, string $confirmation, string $field): void
    {
        self::assertSame([$field], array_keys((new InputValidator())->registration($username, $password, $confirmation)));
    }

    public function testLoginAcceptsShortLegacyPasswords(): void
    {
        self::assertSame([], (new InputValidator())->login('carl', 'x'));
    }

    public function testLoginRequiresBothFieldsAndCapsThePasswordLength(): void
    {
        $validator = new InputValidator();

        self::assertSame(['username', 'password'], array_keys($validator->login('', '')));
        self::assertSame(['password'], array_keys($validator->login('alice', str_repeat('a', 1025))));
    }
}
