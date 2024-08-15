<?php
declare(strict_types=1);

namespace App\Tests\Unit\User;

use App\Modules\Shared\Domain\Exception\UnprocessableEntityDomainException;
use App\Modules\Shared\Domain\ValueObject\Email;
use App\Modules\Shared\Domain\ValueObject\EntityId;
use App\Modules\User\Domain\User;
use DateTime;
use PHPUnit\Framework\TestCase;

class UserTest extends TestCase
{
    public function test_create_user(): void
    {
        $user = User::create('test@example.com', 'password', 'Name', ['ROLE_USER']);
        self::assertInstanceOf(User::class, $user);

        self::assertIsString($user->getId());
        self::assertEquals(36, strlen($user->getId()));
    }

    public function test_create_user_email_validation(): void
    {
        self::expectException(UnprocessableEntityDomainException::class);
        User::create('invalid', 'password', 'Name', []);
    }

    public function test_init_existing_user(): void
    {
        $user = new User(EntityId::create(), new Email('test@example.com'), 'password', 'Name', [],
            new DateTime());
        self::assertInstanceOf(User::class, $user);

        self::assertIsString($user->getId());
        self::assertEquals(36, strlen($user->getId()));
    }

}
