<?php
declare(strict_types=1);

namespace App\Modules\WorkEntity\Domain\Event;

use App\Modules\Shared\Domain\Event\AsyncDomainEventInterface;
use App\Modules\Shared\Domain\Event\DomainEvent;
use App\Modules\WorkEntity\Domain\WorkEntity;

class WorkEntityDeletedDomainEvent extends DomainEvent implements AsyncDomainEventInterface
{
    private WorkEntity $workEntity;

    public function __construct(WorkEntity $workEntity, string $eventId = null, \DateTime $occurredOn = null)
    {
        parent::__construct($eventId, $occurredOn);

        $this->workEntity = $workEntity;
    }

    public static function eventName(): string
    {
        return 'work.entity.soft.deleted';
    }

    public function workEntity(): WorkEntity
    {
        return $this->workEntity;
    }

    public function toPrimitives(): array
    {
        return [
            'workEntity' => $this->workEntity,
        ];
    }

    public static function fromPrimitives(array $body, string $eventId, \DateTime $occurredOn): DomainEvent
    {
        return new self($body['workEntity'], $eventId, $occurredOn);
    }
}
