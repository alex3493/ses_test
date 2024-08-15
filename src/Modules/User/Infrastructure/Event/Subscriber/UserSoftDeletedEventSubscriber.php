<?php
declare(strict_types=1);

namespace App\Modules\User\Infrastructure\Event\Subscriber;

use App\Modules\User\Domain\Event\UserSoftDeletedDomainEvent;
use App\Modules\WorkEntity\Domain\Contract\WorkEntityCommandServiceInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class UserSoftDeletedEventSubscriber
{
    private WorkEntityCommandServiceInterface $service;

    public function __construct(WorkEntityCommandServiceInterface $service)
    {
        $this->service = $service;
    }

    public function __invoke(UserSoftDeletedDomainEvent $event): void
    {
        $this->service->softDeleteForUser($event->getUser()->getId());
    }
}
