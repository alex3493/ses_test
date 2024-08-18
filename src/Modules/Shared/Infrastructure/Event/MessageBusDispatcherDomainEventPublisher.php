<?php
declare(strict_types=1);

namespace App\Modules\Shared\Infrastructure\Event;

use App\Modules\Shared\Domain\Event\DomainEvent;
use App\Modules\Shared\Domain\Event\DomainEventPublisherInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

class MessageBusDispatcherDomainEventPublisher implements DomainEventPublisherInterface
{
    private MessageBusInterface $dispatcher;

    private LoggerInterface $logger;

    public function __construct(MessageBusInterface $dispatcher, LoggerInterface $logger)
    {
        $this->dispatcher = $dispatcher;
        $this->logger = $logger;
    }

    /**
     * @param array<DomainEvent> $domainEvents
     * @return void
     */
    public function publish(array $domainEvents): void
    {
        foreach ($domainEvents as $event) {
            $this->logger->debug('MessageBusDispatcherDomainEventPublisher', [
                'name' => $event::eventName(),
            ]);
            $this->dispatcher->dispatch($event);
        }
    }
}
