<?php
declare(strict_types=1);

namespace App\Tests\Functional;

use App\Modules\Shared\Domain\Message\MercureUpdateMessage;
use App\Modules\WorkEntity\Application\RecordWorkEntityHistoryLog\RecordWorkEntityHistoryLogCommand;
use App\Modules\WorkEntity\Domain\WorkEntity;
use App\Modules\WorkEntity\Domain\WorkEntityActionEnum;
use App\Modules\WorkEntity\Domain\WorkEntityHistoryLog;
use App\Tests\DatabaseTestCase;
use App\Tests\Seeder\WorkEntitySeeder;

class WorkEntityTest extends DatabaseTestCase
{
    public function test_we_can_list_work_entities(): void
    {
        $user = static::$userSeeder->seedUser([
            'name' => 'John Doe',
        ], [], true);

        $token = $user['jwt_token'];

        $client = self::getReusableClient();

        $workEntitySeeder = new WorkEntitySeeder($this->getEntityManager());

        $workEntitySeeder->seedWorkEntities($user['user'], [
            'count' => 20,
            'endDate' => false,
        ]);

        $client->jsonRequest('GET', '/api/web/work-entities?page=1&limit=10&orderBy=startDate&orderType=desc', [], [
            'HTTP_Authorization' => 'Bearer '.$token,
        ]);

        $this->assertResponseIsSuccessful();

        $response = json_decode($client->getResponse()->getContent());

        $this->assertEquals(20, $response->totalItems);
        $this->assertEquals(2, $response->totalPages);
        $this->assertCount(10, $response->items);

        // Most recent work entity comes first. We have seeded work entities with 'endDate' => false option,
        // so the last one should have no endDate.
        // Check that serializer provides a clear flag in response.
        $this->assertTrue($response->items[0]->open);
        // Other work entities should be closed.
        $this->assertFalse($response->items[1]->open);
    }

    public function test_we_can_open_work_entity(): void
    {
        $user = static::$userSeeder->seedUser([
            'name' => 'John Doe',
        ], [], true);

        $token = $user['jwt_token'];

        $client = self::getReusableClient();

        $workEntitySeeder = new WorkEntitySeeder($this->getEntityManager());

        $workEntitySeeder->seedWorkEntities($user['user'], [
            'count' => 20,
        ]);

        $client->jsonRequest('POST', '/api/web/work-entity/open', [], [
            'HTTP_Authorization' => 'Bearer '.$token,
        ]);

        $this->assertResponseIsSuccessful();

        $response = json_decode($client->getResponse()->getContent());

        $this->assertNotEmpty($response->workEntity->id);
        $this->assertEmpty($response->workEntity->endDate);
        $this->assertEquals($user['user']->getId(), $response->workEntity->user->id);

        $this->transport('async')->queue()->assertNotEmpty();

        // Check that we have queued messages of correct class.
        $messages = $this->transport('async')->queue()->messages();

        $this->assertInstanceOf(RecordWorkEntityHistoryLogCommand::class, $messages[0]);
        $this->assertEquals(WorkEntityActionEnum::OPEN, $messages[0]->action());

        $this->assertInstanceOf(MercureUpdateMessage::class, $messages[1]);
        $this->assertEquals('open', $messages[1]->getPayload()['action']);

        $this->assertEmpty($messages[0]->workEntity()->getEndDate());

        $this->transport('async')->process(2);
        $this->transport('async')->queue()->assertEmpty();
        $this->transport('async')->rejected()->assertEmpty();

        $this->getEntityManager()->clear();

        $historyRepository = $this->getRepository(WorkEntityHistoryLog::class);
        $log = $historyRepository->findAll();

        // When we seed work entities we create history log records for every open/close event.
        // Seeding 20 work entities with 'endDate' => true option we create 40 log entries.
        // Make sure that requesting /api/web/work-entity/open we do create new opening log entry.
        $this->assertCount(41, $log);
        $this->assertEquals(WorkEntityActionEnum::OPEN, $log[40]->getAction());
    }

    public function test_we_can_close_work_entity(): void
    {
        $user = static::$userSeeder->seedUser([
            'name' => 'John Doe',
        ], [], true);

        $token = $user['jwt_token'];

        $client = self::getReusableClient();

        $workEntitySeeder = new WorkEntitySeeder($this->getEntityManager());

        $workEntitySeeder->seedWorkEntities($user['user'], [
            'count' => 20,
            'endDate' => false,
        ]);

        $client->jsonRequest('PATCH', '/api/web/work-entity/close', [], [
            'HTTP_Authorization' => 'Bearer '.$token,
        ]);

        $this->assertResponseIsSuccessful();

        $response = json_decode($client->getResponse()->getContent());

        $this->assertNotEmpty($response->workEntity->id);
        $this->assertNotEmpty($response->workEntity->endDate);
        $this->assertEquals($user['user']->getId(), $response->workEntity->user->id);

        $this->transport('async')->queue()->assertNotEmpty();

        // Check that we have queued messages of correct class.
        $messages = $this->transport('async')->queue()->messages();

        $this->assertInstanceOf(RecordWorkEntityHistoryLogCommand::class, $messages[0]);
        $this->assertEquals(WorkEntityActionEnum::CLOSE, $messages[0]->action());

        $this->assertInstanceOf(MercureUpdateMessage::class, $messages[1]);
        $this->assertEquals('close', $messages[1]->getPayload()['action']);

        $this->assertNotEmpty($messages[0]->workEntity()->getEndDate());

        $this->transport('async')->process(2);
        $this->transport('async')->queue()->assertEmpty();
        $this->transport('async')->rejected()->assertEmpty();

        $historyRepository = $this->getRepository(WorkEntityHistoryLog::class);
        $log = $historyRepository->findAll();

        // When we seed work entities we create history log records for every open/close event.
        // Seeding 20 work entities with 'endDate' => false option we only create 39 log entries.
        // Make sure that requesting /api/web/work-entity/close we do create closing log entry.
        $this->assertCount(40, $log);
        $this->assertEquals(WorkEntityActionEnum::CLOSE, $log[39]->getAction());
    }

    public function test_we_cannot_open_work_entity_if_already_open(): void
    {
        $user = static::$userSeeder->seedUser([
            'name' => 'John Doe',
        ], [], true);

        $token = $user['jwt_token'];

        $client = self::getReusableClient();

        $workEntitySeeder = new WorkEntitySeeder($this->getEntityManager());

        $workEntitySeeder->seedWorkEntities($user['user'], [
            'count' => 20,
            'endDate' => false,
        ]);

        $client->jsonRequest('POST', '/api/web/work-entity/open', [], [
            'HTTP_Authorization' => 'Bearer '.$token,
        ]);

        $this->assertResponseStatusCodeSame(422);

        $response = json_decode($client->getResponse()->getContent());

        $this->assertEquals('Work entity is already open', $response->message);
    }

    public function test_we_cannot_close_work_entity_if_not_found_or_already_closed(): void
    {
        $user = static::$userSeeder->seedUser([
            'name' => 'John Doe',
        ], [], true);

        $token = $user['jwt_token'];

        $client = self::getReusableClient();

        $workEntitySeeder = new WorkEntitySeeder($this->getEntityManager());

        $workEntitySeeder->seedWorkEntities($user['user'], [
            'count' => 20,
            'endDate' => true,
        ]);

        $client->jsonRequest('PATCH', '/api/web/work-entity/close', [], [
            'HTTP_Authorization' => 'Bearer '.$token,
        ]);

        $this->assertResponseStatusCodeSame(422);

        $response = json_decode($client->getResponse()->getContent());

        $this->assertEquals('Cannot close work entity - no open work entity found', $response->message);
    }

    public function test_admin_can_soft_delete_work_entity(): void
    {
        $admin = static::$userSeeder->seedUser([
            'email' => 'admin@exampple.com',
            'roles' => ['ROLE_ADMIN'],
        ], [], true);

        $token = $admin['jwt_token'];

        $client = self::getReusableClient();

        $user = static::$userSeeder->seedUser([])['user'];

        $workEntitySeeder = new WorkEntitySeeder($this->getEntityManager());

        $workEntities = $workEntitySeeder->seedWorkEntities($user, [
            'count' => 5,
        ]);

        $client->jsonRequest('PATCH', '/api/admin/work-entity/delete/'.$workEntities[0]->getId(), [], [
            'HTTP_Authorization' => 'Bearer '.$token,
        ]);

        $this->assertResponseIsSuccessful();

        $response = json_decode($client->getResponse()->getContent());

        $this->assertNotEmpty($response->workEntity->deleted_at);

        $workEntityHistoryLogRepository = $this->getRepository(WorkEntityHistoryLog::class);

        // We have two log entries per work entity (we have seeded 5 items).
        $this->assertCount(10, $workEntityHistoryLogRepository->findAll());

        $this->transport('async')->queue()->assertNotEmpty();

        // Check that we have queued messages of correct class.
        $messages = $this->transport('async')->queue()->messages();
        $this->assertInstanceOf(RecordWorkEntityHistoryLogCommand::class, $messages[0]);
        $this->assertEquals(WorkEntityActionEnum::DELETE, $messages[0]->action());
        $this->assertInstanceOf(MercureUpdateMessage::class, $messages[1]);
        $this->assertEquals('delete', $messages[1]->getPayload()['action']);

        $this->transport('async')->process(2);
        $this->transport('async')->queue()->assertEmpty();
        $this->transport('async')->rejected()->assertEmpty();

        // Check that we have appended a new log record.
        $this->assertCount(11, $workEntityHistoryLogRepository->findAll());
        $lastLogEntry = $workEntityHistoryLogRepository->findAll()[10];

        $this->assertEquals(WorkEntityActionEnum::DELETE, $lastLogEntry->getAction());

        $workEntityRepository = $this->getRepository(WorkEntity::class);

        $this->assertCount(4, $workEntityRepository->findAll());

        // Check that we have deleted work entity. Just in case, disable the filter.
        $this->getEntityManager()->getFilters()->disable('softDeleted');

        $this->assertCount(5, $workEntityRepository->findAll());
    }

    public function test_admin_can_force_delete_work_entity(): void
    {
        $admin = static::$userSeeder->seedUser([
            'email' => 'admin@exampple.com',
            'roles' => ['ROLE_ADMIN'],
        ], [], true);

        $token = $admin['jwt_token'];

        $client = self::getReusableClient();

        $user = static::$userSeeder->seedUser([])['user'];

        $workEntitySeeder = new WorkEntitySeeder($this->getEntityManager());

        $workEntities = $workEntitySeeder->seedWorkEntities($user, [
            'count' => 5,
        ]);

        $client->jsonRequest('DELETE', '/api/admin/work-entity/delete/'.$workEntities[0]->getId(), [], [
            'HTTP_Authorization' => 'Bearer '.$token,
        ]);

        $this->assertResponseIsSuccessful();

        $response = json_decode($client->getResponse()->getContent());

        $this->assertEquals('Work entity successfully deleted.', $response->message);

        $workEntityRepository = $this->getRepository(WorkEntity::class);

        // Check that we have deleted work entity. Just in case, disable the filter.
        $this->getEntityManager()->getFilters()->disable('softDeleted');

        $this->assertCount(4, $workEntityRepository->findAll());

        $this->transport('async')->queue()->assertNotEmpty();

        // Check that we have queued the message of correct class.
        $messages = $this->transport('async')->queue()->messages();
        $this->assertInstanceOf(RecordWorkEntityHistoryLogCommand::class, $messages[0]);
        $this->assertInstanceOf(MercureUpdateMessage::class, $messages[1]);
        $this->assertEquals('force-delete', $messages[1]->getPayload()['action']);

        $this->assertEquals(WorkEntityActionEnum::FORCE_DELETE, $messages[0]->action());

        $this->transport('async')->process(2);
        $this->transport('async')->queue()->assertEmpty();
        $this->transport('async')->rejected()->assertEmpty();

        $workEntityHistoryLogRepository = $this->getRepository(WorkEntityHistoryLog::class);

        $log = $workEntityHistoryLogRepository->findAll();
        $this->assertEquals(WorkEntityActionEnum::FORCE_DELETE, $log[10]->getAction());
    }
}
