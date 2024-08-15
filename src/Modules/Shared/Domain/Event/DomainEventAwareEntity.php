<?php
declare(strict_types=1);

namespace App\Modules\Shared\Domain\Event;

abstract class DomainEventAwareEntity
{
    /**
     * @var array<DomainEvent>
     */
    private array $domainEvents = [];

    /**
     * @param DomainEvent $domainEvent
     * @return void
     */
    public function record(DomainEvent $domainEvent): void
    {
        $this->domainEvents[] = $domainEvent;
    }

    /**
     * @return DomainEvent[]
     */
    public function pullDomainEvents(): array
    {
        $events = $this->domainEvents;
        $this->domainEvents = [];

        return $events;
    }
}