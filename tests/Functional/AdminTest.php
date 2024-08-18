<?php
declare(strict_types=1);

namespace App\Tests\Functional;

use App\Modules\User\Domain\Event\UserSoftDeletedDomainEvent;
use App\Modules\User\Domain\User;
use App\Modules\WorkEntity\Application\RecordWorkEntityHistoryLog\RecordWorkEntityHistoryLogCommand;
use App\Modules\WorkEntity\Domain\WorkEntityActionEnum;
use App\Modules\WorkEntity\Domain\WorkEntityHistoryLog;
use App\Tests\DatabaseTestCase;
use App\Tests\Seeder\WorkEntitySeeder;

class AdminTest extends DatabaseTestCase
{
    public function test_admin_can_list_users(): void
    {
        $user = static::$userSeeder->seedUser([
            'name' => 'Admin',
            'roles' => ['ROLE_ADMIN'],
        ], [], true);

        $users = [];

        for ($i = 0; $i < 20; $i++) {
            $users[] = self::$userSeeder->seedUser([
                'name' => 'User '.$i,
                'email' => 'user'.$i.'@example.com',
            ], [
                ['name' => 'iPhone 15', 'expiresAfter' => null],
            ], false)['user'];
        }

        for ($i = 20; $i < 30; $i++) {
            $users[] = self::$userSeeder->seedUser([
                'name' => 'User '.$i,
                'email' => 'user'.$i.'@example.com',
                'deleted' => true,
            ])['user'];
        }

        // Seed some work entities to test "work_entities_count" property in response.
        $workEntitySeeder = new WorkEntitySeeder($this->getEntityManager());
        $workEntitySeeder->seedWorkEntities($users[0], [
            'count' => 10,
        ]);
        $workEntitySeeder->seedWorkEntities($users[1], [
            'count' => 15,
        ]);

        $this->getEntityManager()->clear();

        $token = $user['jwt_token'];

        $client = self::getReusableClient();

        $client->jsonRequest('GET', '/api/admin/users?page=1&limit=10&orderBy=name&orderType=asc', [], [
            'HTTP_Authorization' => 'Bearer '.$token,
        ]);

        $response = json_decode($client->getResponse()->getContent());

        $this->assertResponseIsSuccessful();

        // Check that we have set pagination limit.
        $this->assertCount(10, $response->items);
        // We have seeded 31 users:
        // - admin
        // - 20 users coming from mobile app (device token auth)
        // - 10 users coming from web SPA (JWT auth), but these are soft-deleted.
        // We only list active users.
        $this->assertEquals(21, $response->totalItems);
        // Check that we calculate total pages.
        $this->assertEquals(3, $response->totalPages);

        // The first user in list is admin who initiates the list request.
        // Two users below do have associated work entities.
        $this->assertEquals(10, $response->items[1]->work_entities_count);
        $this->assertEquals(15, $response->items[2]->work_entities_count);
        $this->assertEquals(0, $response->items[3]->work_entities_count);
    }

    public function test_admin_can_create_user(): void
    {
        $user = static::$userSeeder->seedUser([
            'roles' => ['ROLE_ADMIN'],
        ], [], true);

        $token = $user['jwt_token'];

        $client = self::getReusableClient();

        $client->jsonRequest('POST', '/api/admin/users', [
            'email' => 'user@example.com',
            'password' => 'password',
            'name' => 'John Doe',
        ], [
            'HTTP_Authorization' => 'Bearer '.$token,
        ]);

        $response = json_decode($client->getResponse()->getContent());

        $this->assertResponseIsSuccessful();

        $this->assertNotEmpty($response->user->id);
        $this->assertEquals('John Doe', $response->user->name);
    }

    public function test_admin_can_create_admin_user(): void
    {
        $user = static::$userSeeder->seedUser([
            'roles' => ['ROLE_ADMIN'],
        ], [], true);

        $token = $user['jwt_token'];

        $client = self::getReusableClient();

        $client->jsonRequest('POST', '/api/admin/users', [
            'email' => 'user@example.com',
            'password' => 'password',
            'name' => 'John Doe',
            'role' => 'ROLE_ADMIN',
        ], [
            'HTTP_Authorization' => 'Bearer '.$token,
        ]);

        $response = json_decode($client->getResponse()->getContent());

        $this->assertResponseIsSuccessful();

        $this->assertNotEmpty($response->user->id);
        $this->assertEquals('John Doe', $response->user->name);
        $this->assertEquals('ROLE_ADMIN', $response->user->role);
    }

    public function test_admin_can_update_user(): void
    {
        $user = static::$userSeeder->seedUser([
            'email' => 'admin@example.com',
            'roles' => ['ROLE_ADMIN'],
        ], [], true);

        $token = $user['jwt_token'];

        $testUser = static::$userSeeder->seedUser();

        $client = self::getReusableClient();

        $client->jsonRequest('PATCH', '/api/admin/user/'.$testUser['user']->getId(), [
            'email' => 'modified@example.com',
            'password' => 'new_password',
            'name' => 'Jane Doe',
            'role' => 'ROLE_ADMIN',
        ], [
            'HTTP_Authorization' => 'Bearer '.$token,
        ]);

        $response = json_decode($client->getResponse()->getContent());

        $this->assertResponseIsSuccessful();

        $this->assertNotEmpty($response->user->id);
        $this->assertEquals('modified@example.com', $response->user->email);
        $this->assertEquals('Jane Doe', $response->user->name);
        $this->assertEquals('ROLE_ADMIN', $response->user->role);
    }

    public function test_admin_can_soft_delete_user(): void
    {
        $user = static::$userSeeder->seedUser([
            'email' => 'admin@example.com',
            'roles' => ['ROLE_ADMIN'],
        ], [], true);

        $token = $user['jwt_token'];

        $testUser = static::$userSeeder->seedUser();

        $workEntitySeeder = new WorkEntitySeeder($this->getEntityManager());
        $workEntitySeeder->seedWorkEntities($testUser['user'], [
            'count' => 5,
        ]);

        $client = self::getReusableClient();

        $client->jsonRequest('PATCH', '/api/admin/user/delete/'.$testUser['user']->getId(), [], [
            'HTTP_Authorization' => 'Bearer '.$token,
        ]);

        $response = json_decode($client->getResponse()->getContent());

        $this->assertResponseIsSuccessful();

        $this->assertNotEmpty($response->user->deleted_at);

        $this->transport('async')->queue()->assertNotEmpty();
        $this->transport('async')->queue()->assertCount(1);

        $event = $this->transport('async')->queue()->first();

        $this->assertInstanceOf(UserSoftDeletedDomainEvent::class, $event->getMessage());

        $this->transport('async')->process(1);
        $this->transport('async')->rejected()->assertEmpty();

        // We have added async command to messenger queue.
        $count = $this->transport('async')->queue()->count();
        $messages = $this->transport('async')->queue()->messages();
        for ($i = 0; $i < $count; ++$i) {
            $this->assertInstanceOf(RecordWorkEntityHistoryLogCommand::class, $messages[$i]);
        }

        $this->transport('async')->process($count);
        $this->transport('async')->queue()->assertEmpty();
        $this->transport('async')->rejected()->assertEmpty();

        $workEntityHistoryLogRepository = $this->getRepository(WorkEntityHistoryLog::class);

        $log = $workEntityHistoryLogRepository->findAll();

        // We have seeded 5 complete (closed) work entities, so we initially expect 10 records in log.
        // When the user was soft-deleted, we also soft-delete her work entities, so no we expect
        // 5 more records in log.
        $this->assertCount(15, $log);

        // Log start: "open" and "close" actions.
        for ($i = 0; $i < 10; $i++) {
            $expectedAction = $i % 2 == 0 ? WorkEntityActionEnum::OPEN : WorkEntityActionEnum::CLOSE;
            $this->assertEquals($expectedAction, $log[$i]->getAction());
        }

        // Added log records: "delete" action"
        for ($i = 10; $i < 15; $i++) {
            $this->assertEquals(WorkEntityActionEnum::DELETE, $log[$i]->getAction());
        }
    }

    public function test_admin_can_force_delete_user(): void
    {
        $user = static::$userSeeder->seedUser([
            'email' => 'admin@example.com',
            'roles' => ['ROLE_ADMIN'],
        ], [], true);

        $token = $user['jwt_token'];

        $testUser = static::$userSeeder->seedUser();

        $client = self::getReusableClient();

        $client->jsonRequest('DELETE', '/api/admin/user/delete/'.$testUser['user']->getId(), [], [
            'HTTP_Authorization' => 'Bearer '.$token,
        ]);

        $response = json_decode($client->getResponse()->getContent());

        $this->assertResponseIsSuccessful();

        $this->assertEquals('User successfully deleted.', $response->message);

        $userRepository = $this->getRepository(User::class);

        // Check that we have deleted the user. Just in case, disable the filter.
        $this->getEntityManager()->getFilters()->disable('softDeleted');

        $users = $userRepository->findAll();
        $this->assertCount(1, $users);
    }
}
