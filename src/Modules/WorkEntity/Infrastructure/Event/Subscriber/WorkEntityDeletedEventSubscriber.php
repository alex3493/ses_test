<?php
declare(strict_types=1);

namespace App\Modules\WorkEntity\Infrastructure\Event\Subscriber;

use App\Modules\Shared\Domain\Bus\Command\CommandBus;
use App\Modules\WorkEntity\Application\RecordWorkEntityHistoryLog\RecordWorkEntityHistoryLogCommand;
use App\Modules\WorkEntity\Domain\Event\WorkEntityDeletedDomainEvent;
use App\Modules\WorkEntity\Domain\WorkEntityActionEnum;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class WorkEntityDeletedEventSubscriber
{
    private CommandBus $commandBus;

    public function __construct(CommandBus $commandBus)
    {
        $this->commandBus = $commandBus;
    }

    public function __invoke(WorkEntityDeletedDomainEvent $event): void
    {
        $command = new RecordWorkEntityHistoryLogCommand($event->workEntity(), WorkEntityActionEnum::DELETE,
            $event->occurredOn());

        $this->commandBus->dispatch($command);
    }
}
