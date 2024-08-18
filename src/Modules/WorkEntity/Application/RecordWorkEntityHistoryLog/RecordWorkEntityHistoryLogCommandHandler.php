<?php
declare(strict_types=1);

namespace App\Modules\WorkEntity\Application\RecordWorkEntityHistoryLog;

use App\Modules\Shared\Domain\Bus\Command\CommandHandler;
use App\Modules\WorkEntity\Domain\Contract\WorkEntityHistoryLogRepositoryInterface;
use App\Modules\WorkEntity\Domain\Contract\WorkEntityQueryServiceInterface;
use App\Modules\WorkEntity\Domain\WorkEntityActionEnum;
use App\Modules\WorkEntity\Domain\WorkEntityHistoryLog;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

class RecordWorkEntityHistoryLogCommandHandler implements CommandHandler
{
    private WorkEntityHistoryLogRepositoryInterface $repository;

    private WorkEntityQueryServiceInterface $workEntityQueryService;

    public function __construct(
        WorkEntityHistoryLogRepositoryInterface $repository, WorkEntityQueryServiceInterface $workEntityQueryService
    ) {
        $this->repository = $repository;

        $this->workEntityQueryService = $workEntityQueryService;
    }

    public function __invoke(RecordWorkEntityHistoryLogCommand $command): void
    {
        if ($command->action() !== WorkEntityActionEnum::FORCE_DELETE) {
            // Note: $command->workEntity() gives us a PHP object. However, when we have to create and persist
            // a new entity (log record) related to work entity, we have to tell doctrine to attach owning side
            // entity to UOW.
            // TODO: is there a better way?
            $workEntity = $this->workEntityQueryService->findById($command->workEntity()->getId());
            $logEntry = WorkEntityHistoryLog::create($workEntity, $command->action(), $command->workEntity(),
                $command->issuedAt());
        } else {
            // Work entity was already removed from the database.
            // We have to detach work entity from UOW before we can persist log entry with NULL FK.
            $this->repository->clear();
            $logEntry = WorkEntityHistoryLog::create(null, $command->action(), $command->workEntity(),
                $command->issuedAt());
        }

        try {
            $this->repository->save($logEntry);
        } catch (\Exception $e) {
            // This is a fatal error, avoid retries in messenger queue.
            throw new UnrecoverableMessageHandlingException($e->getMessage());
        }
    }
}
