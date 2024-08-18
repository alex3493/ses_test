<?php
declare(strict_types=1);

namespace App\Modules\WorkEntity\Application\RecordWorkEntityHistoryLog;

use App\Modules\Shared\Domain\Bus\Command\AsyncCommand;
use App\Modules\WorkEntity\Domain\WorkEntity;
use App\Modules\WorkEntity\Domain\WorkEntityActionEnum;

class RecordWorkEntityHistoryLogCommand implements AsyncCommand
{
    private WorkEntity $workEntity;

    private WorkEntityActionEnum $action;

    private \DateTime $issuedAt;

    public function __construct(WorkEntity $workEntity, WorkEntityActionEnum $action, \DateTime $issuedAt)
    {
        $this->workEntity = $workEntity;
        $this->action = $action;
        $this->issuedAt = $issuedAt;
    }

    public function workEntity(): WorkEntity
    {
        return $this->workEntity;
    }

    public function action(): WorkEntityActionEnum
    {
        return $this->action;
    }

    public function issuedAt(): \DateTime
    {
        return $this->issuedAt;
    }
}
