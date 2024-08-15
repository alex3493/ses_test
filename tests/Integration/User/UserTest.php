<?php
declare(strict_types=1);

namespace App\Tests\Integration\User;

use App\Modules\Shared\Domain\Exception\ValidationException;
use App\Modules\User\Application\AuthUser\LogoutWebUser\LogoutWebUserRequest;
use App\Modules\User\Application\AuthUser\LogoutWebUser\LogoutWebUserUseCase;
use App\Modules\User\Application\AuthUser\UpdateUser\UpdateUserRequest;
use App\Modules\User\Application\AuthUser\UpdateUser\UpdateUserUseCase;
use App\Modules\User\Application\Common\CreateUser\CreateUserRequest;
use App\Modules\User\Application\Common\CreateUser\CreateUserUseCase;
use App\Tests\DatabaseTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class UserTest extends DatabaseTestCase
{
    public function test_create_user_use_case(): void
    {
        $container = static::getContainer();

        $validator = $container->get(ValidatorInterface::class);

        $request = new CreateUserRequest($validator, 'test@test.com', 'password', 'password', 'Name');

        /** @var CreateUserUseCase $useCase */
        $useCase = $container->get(CreateUserUseCase::class);

        /** @var \App\Modules\User\Application\Common\CreateUser\CreateUserResponse $response */
        $response = $useCase->run($request);

        $this->assertEquals('test@test.com', $response->user->getEmail());

        // Check that we hash user password.
        $this->assertNotEquals('password', $response->user->getPassword());

        $this->assertCount(1, $response->user->getRoles());
        $this->assertEquals('ROLE_USER', $response->user->getRole());

        $connection = $this->getEntityManager()->getConnection();
        $sql = 'SELECT roles FROM user WHERE id = :id';
        $stmt = $connection->prepare($sql);
        $stmt->bindValue('id', $response->user->getId());

        /** @var \Doctrine\DBAL\Result $result */
        $result = $stmt->executeQuery();
        $roles = json_decode($result->fetchOne());

        // Check that role is persisted in DB. We cannot use User::getRoles() because it
        // decorates DB data, injecting ROLE_USER if no roles are stored.
        $this->assertCount(1, $roles);
        $this->assertEquals('ROLE_USER', $roles[0]);
    }

    public function test_update_user_use_case(): void
    {
        $container = static::getContainer();

        $user = self::$userSeeder->seedUser();

        $request = new UpdateUserRequest($user['user']->getId(), 'Jane Doe');

        /** @var UpdateUserUseCase $useCase */
        $useCase = $container->get(UpdateUserUseCase::class);
        $response = $useCase->run($request);

        $this->assertEquals('test@example.com', $response->user->getEmail());
        $this->assertEquals('Jane Doe', $response->user->getName());

        // Admin user.
        $user = self::$userSeeder->seedUser([
            'email' => 'admin@example.com',
            'roles' => ['ROLE_ADMIN'],
        ]);

        $request = new UpdateUserRequest($user['user']->getId(), 'Jane Doe');

        /** @var UpdateUserUseCase $useCase */
        $useCase = $container->get(UpdateUserUseCase::class);
        $response = $useCase->run($request);

        $this->assertEquals('admin@example.com', $response->user->getEmail());
        $this->assertEquals('Jane Doe', $response->user->getName());

        // Check that user roles are not affected by update.
        $this->assertCount(2, $response->user->getRoles());
        $this->assertContains('ROLE_ADMIN', $response->user->getRoles());
        $this->assertEquals('ROLE_ADMIN', $response->user->getRole());
    }

    public function test_create_user_use_case_error_email_already_taken(): void
    {
        $container = static::getContainer();

        $validator = $container->get(ValidatorInterface::class);

        self::$userSeeder->seedUser([
            'email' => 'test@test.com',
        ]);

        $request = new CreateUserRequest($validator, 'test@test.com', 'password', 'password', 'John Doe');

        /** @var CreateUserUseCase $useCase */
        $useCase = $container->get(CreateUserUseCase::class);

        $this->expectException(ValidationException::class);
        $useCase->run($request);
    }

    public function test_logout_user_use_case(): void
    {
        $container = static::getContainer();

        $user = self::$userSeeder->seedUser([], [], true);

        $request = new LogoutWebUserRequest($user['user']->getId());

        /** @var \App\Modules\User\Application\AuthUser\LogoutWebUser\LogoutWebUserUseCase $useCase */
        $useCase = $container->get(LogoutWebUserUseCase::class);

        /** @var \App\Modules\User\Application\AuthUser\LogoutWebUser\LogoutWebUserResponse $response
         */
        $response = $useCase->run($request);

        $this->assertEquals('You have successfully logged out', $response->message);
    }

}
