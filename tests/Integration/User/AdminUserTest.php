<?php
declare(strict_types=1);

namespace App\Tests\Integration\User;

use App\Modules\User\Application\Admin\AdminUpdateUser\AdminUpdateUserRequest;
use App\Modules\User\Application\Admin\AdminUpdateUser\AdminUpdateUserUseCase;
use App\Modules\User\Application\Admin\ForceDeleteUser\ForceDeleteUserRequest;
use App\Modules\User\Application\Admin\ForceDeleteUser\ForceDeleteUserUseCase;
use App\Modules\User\Application\Admin\SoftDeleteUser\SoftDeleteUserRequest;
use App\Modules\User\Application\Admin\SoftDeleteUser\SoftDeleteUserUseCase;
use App\Modules\User\Application\Admin\UserList\UserListRequest;
use App\Modules\User\Application\Admin\UserList\UserListUseCase;
use App\Modules\User\Application\Common\CreateUser\CreateUserRequest;
use App\Modules\User\Application\Common\CreateUser\CreateUserUseCase;
use App\Tests\DatabaseTestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class AdminUserTest extends DatabaseTestCase
{
    public function test_admin_user_list_use_case(): void
    {
        $container = static::getContainer();

        // We now restrict access to /api/admin routes in security config.
        // Use case test bypasses global security check, so there is no need to mock security here.
//        $security = $this->createMock(Security::class);
//        $security->method('isGranted')->willReturn(true);
//        $container->set(Security::class, $security);

        for ($i = 0; $i < 20; $i++) {
            self::$userSeeder->seedUser([
                'email' => 'user' . $i . '@example.com',
            ]);
        }

        for ($i = 20; $i < 30; $i++) {
            self::$userSeeder->seedUser([
                'email' => 'user' . $i . '@example.com',
                'deleted' => true,
            ]);
        }

        // Default user list.
        $request = new UserListRequest(1, 10, 'id', 'ASC');

        /** @var UserListUseCase $useCase */
        $useCase = $container->get(UserListUseCase::class);

        $response = $useCase->run($request);

        $this->assertCount(10, $response->items);
        $this->assertEquals(20, $response->totalItems);
        $this->assertEquals(2, $response->totalPages);

        // User list including soft-deleted users.
        $request = new UserListRequest(1, 10, 'id', 'ASC', true);

        $response = $useCase->run($request);

        $this->assertCount(10, $response->items);
        $this->assertEquals(30, $response->totalItems);
        $this->assertEquals(3, $response->totalPages);
    }

    public function test_admin_create_user_use_case(): void
    {
        $container = static::getContainer();

        $validator = $container->get(ValidatorInterface::class);

        $request = new CreateUserRequest($validator, 'test@test.com', 'password', 'password', 'Name', ['ROLE_ADMIN']);

        /** @var CreateUserUseCase $useCase */
        $useCase = $container->get(CreateUserUseCase::class);

        $response = $useCase->run($request);

        $this->assertEquals('test@test.com', $response->user->getEmail());

        // Check that we hash user password.
        $this->assertNotEquals('password', $response->user->getPassword());

        $this->assertCount(2, $response->user->getRoles());
        $this->assertEquals('ROLE_ADMIN', $response->user->getRole());

        $connection = $this->getEntityManager()->getConnection();
        $sql = 'SELECT roles FROM user WHERE id = :id';
        $stmt = $connection->prepare($sql);
        $stmt->bindValue('id', $response->user->getId());

        /** @var \Doctrine\DBAL\Result $result */
        $result = $stmt->executeQuery();
        $roles = json_decode($result->fetchOne());

        // Check that role is persisted in DB. We cannot use User::getRoles() because it
        // decorates DB data, always injecting ROLE_USER.
        $this->assertCount(1, $roles);
        $this->assertEquals('ROLE_ADMIN', $roles[0]);
    }

    public function test_admin_update_user_use_case(): void
    {
        $container = static::getContainer();

        $user = self::$userSeeder->seedUser();

        $validator = $container->get(ValidatorInterface::class);

        $request = new AdminUpdateUserRequest($validator, $user['user']->getId(), 'updated@example.com', 'Jane Doe',
            'new_password', ['ROLE_ADMIN']);

        /** @var AdminUpdateUserUseCase $useCase */
        $useCase = $container->get(AdminUpdateUserUseCase::class);
        $response = $useCase->run($request);

        $this->assertEquals('updated@example.com', $response->user->getEmail());
        $this->assertEquals('Jane Doe', $response->user->getName());

        $this->assertCount(2, $response->user->getRoles());
        $this->assertContains('ROLE_ADMIN', $response->user->getRoles());
        $this->assertEquals('ROLE_ADMIN', $response->user->getRole());
    }

    public function test_admin_soft_delete_user_use_case(): void
    {
        $container = static::getContainer();

        $user = self::$userSeeder->seedUser();

        $request = new SoftDeleteUserRequest($user['user']->getId());

        /** @var SoftDeleteUserUseCase $useCase */
        $useCase = $container->get(SoftDeleteUserUseCase::class);
        $response = $useCase->run($request);

        $this->assertNotEmpty($response->user->getDeletedAt());
    }

    public function test_admin_force_delete_user_use_case(): void
    {
        $container = static::getContainer();

        $user = self::$userSeeder->seedUser();

        $request = new ForceDeleteUserRequest($user['user']->getId());

        /** @var ForceDeleteUserUseCase $useCase */
        $useCase = $container->get(ForceDeleteUserUseCase::class);
        $response = $useCase->run($request);

        $this->assertEquals('User successfully deleted.', $response->message);
    }

    public function test_create_user_console_command(): void
    {
        static::getContainer();
        $application = new Application(self::$kernel);

        $command = $application->find('app:add-user');
        $commandTester = new CommandTester($command);
        $commandTester->execute([
            // Pass arguments to the helper.
            'email' => 'admin@example.com',
            'password' => 'password',
            'name' => 'John Doe',
            '--admin' => true,
        ]);

        $commandTester->assertCommandIsSuccessful();

        // the output of the command in the console
        $output = $commandTester->getDisplay();
        $this->assertStringContainsString('[OK] Administrator user was successfully created: admin@example.com',
            $output);

        $commandTester->execute([
            // Pass arguments to the helper.
            'email' => 'user@example.com',
            'password' => 'password',
            'name' => 'John Doe',
            // '--admin' => true,
        ]);

        $commandTester->assertCommandIsSuccessful();

        // the output of the command in the console
        $output = $commandTester->getDisplay();
        $this->assertStringContainsString('[OK] User was successfully created: user@example.com', $output);
    }
}
