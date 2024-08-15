<?php
declare(strict_types=1);

namespace App\Modules\Shared\Domain\Event;

interface DomainEventPublisherInterface
{
    /**
     * @param array<DomainEvent> $domainEvents
     * @return void
     */
    public function publish(array $domainEvents): void;
}