<?php
declare(strict_types=1);

namespace App\Modules\Shared\Infrastructure\Bus;

use App\Modules\Shared\Domain\Bus\Command\Command;
use App\Modules\Shared\Domain\Bus\Command\CommandBus;
use App\Modules\Shared\Domain\Bus\Contract\CommandResponse;
use InvalidArgumentException;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\Exception\NoHandlerForMessageException;
use Symfony\Component\Messenger\HandleTrait;
use Symfony\Component\Messenger\MessageBusInterface;

class MessengerCommandBus implements CommandBus
{
    use HandleTrait {
        handle as handleCommand;
    }

    private MessageBusInterface $messageBus;

    public function __construct(MessageBusInterface $commandBus)
    {
        $this->messageBus = $commandBus;
    }

    /**
     * @param Command $command
     * @return CommandResponse|null
     * @throws \Throwable
     *
     * We support both commands that return data and those that do not return anything,
     * so we are prepared to use async messenger transport with commands.
     */
    public function dispatch(Command $command): CommandResponse|null
    {
        try {
            return $this->handleCommand($command);
        } catch (NoHandlerForMessageException $e) {
            throw new InvalidArgumentException(sprintf('The command has not a valid handler: %s', $command::class));
        } catch (HandlerFailedException $e) {
            throw $e->getPrevious() ?? $e;
        }
    }
}
