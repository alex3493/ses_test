<?php
declare(strict_types=1);

namespace App\Modules\WorkEntity\Infrastructure\Persistence;

use App\Modules\Shared\Domain\Event\DomainEventPublisherInterface;
use App\Modules\Shared\Domain\Exception\NotFoundDomainException;
use App\Modules\Shared\Domain\Exception\UnprocessableEntityDomainException;
use App\Modules\Shared\Domain\Message\MercureUpdateMessage;
use App\Modules\User\Domain\Contract\UserServiceInterface;
use App\Modules\WorkEntity\Domain\Contract\WorkEntityCommandServiceInterface;
use App\Modules\WorkEntity\Domain\Event\WorkEntityForceDeletedDomainEvent;
use App\Modules\WorkEntity\Domain\WorkEntity;
use App\Modules\WorkEntity\Domain\WorkEntityActionEnum;
use App\Modules\WorkEntity\Infrastructure\Persistence\Doctrine\WorkEntityRepository;
use Symfony\Component\Messenger\MessageBusInterface;

class WorkEntityCommandService implements WorkEntityCommandServiceInterface
{
    private WorkEntityRepository $repository;

    private UserServiceInterface $userService;

    private DomainEventPublisherInterface $publisher;

    private MessageBusInterface $bus;

    public function __construct(
        WorkEntityRepository $repository, UserServiceInterface $userService, DomainEventPublisherInterface $publisher,
        MessageBusInterface $bus
    ) {
        $this->repository = $repository;
        $this->userService = $userService;
        $this->publisher = $publisher;
        $this->bus = $bus;
    }

    /**
     * @param string $userId
     * @return int
     */
    public function softDeleteForUser(string $userId): int
    {
        return $this->repository->softDeleteForUser($userId);
    }

    /**
     * @param string $userId
     * @param WorkEntityActionEnum $action
     * @return WorkEntity
     * @throws NotFoundDomainException
     * @throws UnprocessableEntityDomainException
     * @throws \Doctrine\ORM\NonUniqueResultException
     * @throws \Doctrine\ORM\Query\QueryException
     */
    public function createOrUpdate(string $userId, WorkEntityActionEnum $action): WorkEntity
    {
        $latestWorkEntity = $this->repository->getLatestWorkEntityForUser($userId);

        $alreadyOpen = ! is_null($latestWorkEntity) && $latestWorkEntity->isOpen();

        $user = $this->userService->findById($userId);

        if (is_null($user)) {
            throw new NotFoundDomainException('User not found');
        }

        if ($action === WorkEntityActionEnum::OPEN) {
            if ($alreadyOpen) {
                throw new UnprocessableEntityDomainException('Work entity is already open');
            }

            $workEntity = WorkEntity::create($user, new \DateTime());
            $this->repository->save($workEntity);

            $this->publisher->publish($workEntity->pullDomainEvents());

            $this->publishMercureMessage($workEntity, WorkEntityActionEnum::OPEN);

            return $workEntity;
        } else {
            // Close action.
            if (is_null($latestWorkEntity) || ! $latestWorkEntity->isOpen()) {
                throw new UnprocessableEntityDomainException('Cannot close work entity - no open work entity found');
            }
            $latestWorkEntity->close();

            // TODO: move to doctrine life-cycle hook.
            $latestWorkEntity->setUpdatedAt(new \DateTime());

            $this->repository->save($latestWorkEntity);

            $this->publisher->publish($latestWorkEntity->pullDomainEvents());

            $this->publishMercureMessage($latestWorkEntity, WorkEntityActionEnum::CLOSE);

            return $latestWorkEntity;
        }
    }

    /**
     * @param string $id
     * @return void
     * @throws NotFoundDomainException
     */
    public function forceDelete(string $id): void
    {
        $workEntity = $this->repository->find($id);

        if (is_null($workEntity)) {
            throw new NotFoundDomainException('Work entity not found');
        }

        $workEntity->record(new WorkEntityForceDeletedDomainEvent($workEntity));

        $this->repository->delete($workEntity);

        $this->publisher->publish($workEntity->pullDomainEvents());

        $this->publishMercureMessage($workEntity, WorkEntityActionEnum::FORCE_DELETE);
    }

    /**
     * @param string $id
     * @return WorkEntity
     * @throws NotFoundDomainException
     */
    public function softDelete(string $id): WorkEntity
    {
        /** @var WorkEntity $workEntity */
        $workEntity = $this->repository->find($id);

        if (is_null($workEntity)) {
            throw new NotFoundDomainException('Work entity not found');
        }

        $workEntity->delete();

        $this->repository->save($workEntity);

        $this->publisher->publish($workEntity->pullDomainEvents());

        $this->publishMercureMessage($workEntity, WorkEntityActionEnum::DELETE);

        return $workEntity;
    }

    /**
     * @param WorkEntity $workEntity
     * @param WorkEntityActionEnum $action
     * @return void
     */
    private function publishMercureMessage(WorkEntity $workEntity, WorkEntityActionEnum $action): void
    {
        $topic = 'work-entity-updates';

        $payload = [
            'workEntityId' => $workEntity->getId(),
            'action' => $action->value,
        ];

        $this->bus->dispatch(new MercureUpdateMessage($topic, $payload));
    }
}
