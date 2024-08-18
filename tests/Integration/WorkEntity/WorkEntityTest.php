<?php
declare(strict_types=1);

namespace App\Tests\Integration\WorkEntity;

use App\Modules\Shared\Domain\Bus\Command\CommandBus;
use App\Modules\Shared\Domain\Bus\Query\QueryBus;
use App\Modules\Shared\Domain\Message\MercureUpdateMessage;
use App\Modules\User\Application\Admin\SoftDeleteUser\SoftDeleteUserRequest;
use App\Modules\User\Application\Admin\SoftDeleteUser\SoftDeleteUserUseCase;
use App\Modules\User\Domain\Event\UserSoftDeletedDomainEvent;
use App\Modules\WorkEntity\Application\Admin\ForceDeleteWorkEntity\ForceDeleteWorkEntityCommand;
use App\Modules\WorkEntity\Application\Admin\SoftDeleteWorkEntity\SoftDeleteWorkEntityCommand;
use App\Modules\WorkEntity\Application\CreateOrUpdateWorkEntity\CreateOrUpdateWorkEntityCommand;
use App\Modules\WorkEntity\Application\RecordWorkEntityHistoryLog\RecordWorkEntityHistoryLogCommand;
use App\Modules\WorkEntity\Application\WorkEntityList\WorkEntityListQuery;
use App\Modules\WorkEntity\Domain\WorkEntity;
use App\Modules\WorkEntity\Domain\WorkEntityActionEnum;
use App\Modules\WorkEntity\Domain\WorkEntityHistoryLog;
use App\Tests\DatabaseTestCase;
use App\Tests\Seeder\WorkEntitySeeder;

class WorkEntityTest extends DatabaseTestCase
{
    public function test_work_entity_list_use_case(): void
    {
        $seeder = new WorkEntitySeeder($this->getEntityManager());

        $user = self::$userSeeder->seedUser()['user'];

        $anotherUser = self::$userSeeder->seedUser([
            'email' => 'another@example.com',
        ])['user'];

        $workEntities = $seeder->seedWorkEntities($user, [
            'count' => 20,
            'endDate' => false,
        ]);

        $otherWorkEntities = $seeder->seedWorkEntities($anotherUser, [
            'count' => 10,
            'endDate' => false,
        ]);

        $container = static::getContainer();
        $query = new WorkEntityListQuery($user->getId(), 1, 10, 'startDate', 'DESC', false);

        $queryBus = $container->get(QueryBus::class);

        $response = $queryBus->ask($query);

        $this->assertEquals(20, $response->totalItems);
        $this->assertEquals(2, $response->totalPages);
        $this->assertCount(10, $response->items);

        $this->assertGreaterThan($response->items[1]->getStartDate()->getTimeStamp(),
            $response->items[0]->getStartDate()->getTimeStamp());
        $this->assertGreaterThan($response->items[2]->getStartDate()->getTimeStamp(),
            $response->items[1]->getStartDate()->getTimeStamp());

        $this->assertEmpty($response->items[0]->getEndDate());
        $this->assertNotEmpty($response->items[1]->getEndDate());
    }

    public function test_we_can_open_and_close_first_work_entity(): void
    {
        $user = self::$userSeeder->seedUser()['user'];

        $container = static::getContainer();

        $commandBus = $container->get(CommandBus::class);

        $command = new CreateOrUpdateWorkEntityCommand($user->getId(), WorkEntityActionEnum::OPEN);

        $response = $commandBus->dispatch($command);

        $id = $response->workEntity->getId();

        $this->assertNotEmpty($id);
        $this->assertNotEmpty($response->workEntity->getStartDate());
        $this->assertEmpty($response->workEntity->getEndDate());
        $this->assertEmpty($response->workEntity->getUpdatedAt());

        $command = new CreateOrUpdateWorkEntityCommand($user->getId(), WorkEntityActionEnum::CLOSE);

        $response = $commandBus->dispatch($command);

        $this->assertEquals($id, $response->workEntity->getId());
        $this->assertNotEmpty($response->workEntity->getEndDate());
        $this->assertNotEmpty($response->workEntity->getUpdatedAt());

        // We just opened and closed our first work entity. We expect two events in queue.
        $this->transport('async')->queue()->assertNotEmpty();
        $this->transport('async')->queue()->assertCount(4);

        $messages = $this->transport('async')->queue()->messages();

        $this->assertInstanceOf(RecordWorkEntityHistoryLogCommand::class, $messages[0]);
        $this->assertEquals(WorkEntityActionEnum::OPEN, $messages[0]->action());

        $this->assertInstanceOf(MercureUpdateMessage::class, $messages[1]);
        $this->assertEquals('open', $messages[1]->getPayload()['action']);

        $this->assertInstanceOf(RecordWorkEntityHistoryLogCommand::class, $messages[2]);
        $this->assertEquals(WorkEntityActionEnum::CLOSE, $messages[2]->action());

        $this->assertInstanceOf(MercureUpdateMessage::class, $messages[3]);
        $this->assertEquals('close', $messages[3]->getPayload()['action']);

        $this->transport('async')->process(4);
        $this->transport('async')->queue()->assertEmpty();
        $this->transport('async')->rejected()->assertEmpty();
    }

    public function test_we_can_add_open_work_entity(): void
    {
        $seeder = new WorkEntitySeeder($this->getEntityManager());

        $user = self::$userSeeder->seedUser()['user'];

        $workEntities = $seeder->seedWorkEntities($user, [
            'count' => 5,
            'endDate' => true,
        ]);

        $container = static::getContainer();
        $commandBus = $container->get(CommandBus::class);

        $command = new CreateOrUpdateWorkEntityCommand($user->getId(), WorkEntityActionEnum::OPEN);

        $response = $commandBus->dispatch($command);

        $this->assertNotEmpty($response->workEntity->getStartDate());
        $this->assertEmpty($response->workEntity->getEndDate());

        $repository = $this->getRepository(WorkEntity::class);
        $workEntities = $repository->findAll();

        $this->assertCount(6, $workEntities);

        // We just opened a work entity. We expect events in queue.
        $this->transport('async')->queue()->assertCount(2);

        $messages = $this->transport('async')->queue()->messages();

        $this->assertInstanceOf(RecordWorkEntityHistoryLogCommand::class, $messages[0]);
        $this->assertEquals(WorkEntityActionEnum::OPEN, $messages[0]->action());

        $this->assertInstanceOf(MercureUpdateMessage::class, $messages[1]);
        $this->assertEquals('open', $messages[1]->getPayload()['action']);

        $this->transport('async')->process(2);
        $this->transport('async')->queue()->assertEmpty();
        $this->transport('async')->rejected()->assertEmpty();
    }

    public function test_we_can_close_work_entity(): void
    {
        $seeder = new WorkEntitySeeder($this->getEntityManager());

        $user = self::$userSeeder->seedUser()['user'];

        $workEntities = $seeder->seedWorkEntities($user, [
            'count' => 5,
            'endDate' => false,
        ]);

        $container = static::getContainer();
        $commandBus = $container->get(CommandBus::class);

        $command = new CreateOrUpdateWorkEntityCommand($user->getId(), WorkEntityActionEnum::CLOSE);

        $response = $commandBus->dispatch($command);

        $this->assertNotEmpty($response->workEntity->getEndDate());
        $this->assertNotEmpty($response->workEntity->getUpdatedAt());

        $repository = $this->getRepository(WorkEntity::class);
        $workEntities = $repository->findAll();

        $this->assertCount(5, $workEntities);

        // We just closed a work entity. We expect events in queue.
        $this->transport('async')->queue()->assertCount(2);

        $messages = $this->transport('async')->queue()->messages();

        $this->assertInstanceOf(RecordWorkEntityHistoryLogCommand::class, $messages[0]);
        $this->assertEquals(WorkEntityActionEnum::CLOSE, $messages[0]->action());

        $this->assertInstanceOf(MercureUpdateMessage::class, $messages[1]);
        $this->assertEquals('close', $messages[1]->getPayload()['action']);

        $this->transport('async')->process(2);
        $this->transport('async')->queue()->assertEmpty();
        $this->transport('async')->rejected()->assertEmpty();
    }

    public function test_error_trying_to_close_work_entity_if_not_found_or_already_closed(): void
    {
        $seeder = new WorkEntitySeeder($this->getEntityManager());

        $user = self::$userSeeder->seedUser()['user'];

        $container = static::getContainer();
        $commandBus = $container->get(CommandBus::class);

        $command = new CreateOrUpdateWorkEntityCommand($user->getId(), WorkEntityActionEnum::CLOSE);

        $this->expectExceptionCode(422);
        $commandBus->dispatch($command);

        $seeder->seedWorkEntities($user, [
            'count' => 5,
            'endDate' => true,
        ]);

        $this->expectExceptionCode(422);
        $commandBus->dispatch($command);
    }

    public function test_error_trying_to_open_work_entity_if_already_open(): void
    {
        $seeder = new WorkEntitySeeder($this->getEntityManager());

        $user = self::$userSeeder->seedUser()['user'];

        $container = static::getContainer();
        $commandBus = $container->get(CommandBus::class);

        $seeder->seedWorkEntities($user, [
            'count' => 5,
            'endDate' => false,
        ]);

        $command = new CreateOrUpdateWorkEntityCommand($user->getId(), WorkEntityActionEnum::OPEN);

        $this->expectExceptionCode(422);
        $commandBus->dispatch($command);
    }

    public function test_we_soft_delete_work_entity_when_user_soft_deleted(): void
    {
        $seeder = new WorkEntitySeeder($this->getEntityManager());

        $user = self::$userSeeder->seedUser()['user'];

        $workEntities = $seeder->seedWorkEntities($user);

        $this->assertNotEmpty($workEntities);

        $container = static::getContainer();

        $request = new SoftDeleteUserRequest($user->getId());

        /** @var SoftDeleteUserUseCase $useCase */
        $useCase = $container->get(SoftDeleteUserUseCase::class);

        $response = $useCase->run($request);

        $this->assertEquals($user->getId(), $response->user->getId());
        $this->assertNotNull($response->user->getDeletedAt());

        $this->transport('async')->queue()->assertCount(1);
        $event = $this->transport('async')->queue()->first();

        $this->assertInstanceOf(UserSoftDeletedDomainEvent::class, $event->getMessage());

        $this->transport('async')->process(1);

        $count = $this->transport('async')->queue()->count();

        $this->transport('async')->process($count);
        $this->transport('async')->queue()->assertEmpty();
        $this->transport('async')->rejected()->assertEmpty();

        $repository = $this->getRepository(WorkEntity::class);
        $workEntities = $repository->findAll();

        // We have global "softDeleted" filter defined in doctrine config, so we expect empty query result here.
        $this->assertCount(0, $workEntities);
    }

    public function test_soft_delete_work_entity_use_case(): void
    {
        $seeder = new WorkEntitySeeder($this->getEntityManager());

        $container = static::getContainer();
        $commandBus = $container->get(CommandBus::class);

        $user = self::$userSeeder->seedUser()['user'];
        $workEntities = $seeder->seedWorkEntities($user, [
            'count' => 5,
        ]);

        $command = new SoftDeleteWorkEntityCommand($workEntities[0]->getId());

        $response = $commandBus->dispatch($command);

        $this->assertNotEmpty($response->workEntity->getDeletedAt());

        $this->transport('async')->queue()->assertCount(2);

        $messages = $this->transport('async')->queue()->messages();

        $this->assertInstanceOf(RecordWorkEntityHistoryLogCommand::class, $messages[0]);
        $this->assertEquals(WorkEntityActionEnum::DELETE, $messages[0]->action());

        $this->assertInstanceOf(MercureUpdateMessage::class, $messages[1]);
        $this->assertEquals('delete', $messages[1]->getPayload()['action']);

        $this->transport('async')->process(2);
        $this->transport('async')->queue()->assertEmpty();
        $this->transport('async')->rejected()->assertEmpty();

        $repository = $this->getRepository(WorkEntity::class);

        $this->assertCount(4, $repository->findAll());

        $this->getEntityManager()->getFilters()->disable('softDeleted');

        $this->assertCount(5, $repository->findAll());
    }

    public function test_force_delete_work_entity_use_case(): void
    {
        $seeder = new WorkEntitySeeder($this->getEntityManager());

        $container = static::getContainer();
        $commandBus = $container->get(CommandBus::class);

        $user = self::$userSeeder->seedUser()['user'];
        $workEntities = $seeder->seedWorkEntities($user, [
            'count' => 2,
        ]);

        $command = new ForceDeleteWorkEntityCommand($workEntities[0]->getId());

        $response = $commandBus->dispatch($command);

        $this->assertEquals('Work entity successfully deleted.', $response->message);

        $repository = $this->getRepository(WorkEntity::class);

        $this->getEntityManager()->getFilters()->disable('softDeleted');

        $this->assertCount(1, $repository->findAll());

        $this->transport('async')->queue()->assertCount(2);

        $messages = $this->transport('async')->queue()->messages();

        $this->assertInstanceOf(RecordWorkEntityHistoryLogCommand::class, $messages[0]);
        $this->assertEquals(WorkEntityActionEnum::FORCE_DELETE, $messages[0]->action());

        $this->assertInstanceOf(MercureUpdateMessage::class, $messages[1]);
        $this->assertEquals('force-delete', $messages[1]->getPayload()['action']);

        $this->transport('async')->process(2);
        $this->transport('async')->queue()->assertEmpty();
        $this->transport('async')->rejected()->assertEmpty();

        $workEntityHistoryLogRepository = $this->getRepository(WorkEntityHistoryLog::class);

        $log = $workEntityHistoryLogRepository->findAll();

        $this->assertEquals(WorkEntityActionEnum::FORCE_DELETE, $log[4]->getAction());
        $this->assertNull($log[4]->getWorkEntity());

        $this->assertNull($log[0]->getWorkEntity());
        $this->assertNull($log[1]->getWorkEntity());
    }
}
