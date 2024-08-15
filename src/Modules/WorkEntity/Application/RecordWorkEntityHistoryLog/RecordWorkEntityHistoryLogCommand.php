<?php
declare(strict_types=1);

namespace App\Modules\WorkEntity\Application\RecordWorkEntityHistoryLog;

use App\Modules\Shared\Domain\Bus\Command\Command;
use App\Modules\WorkEntity\Domain\WorkEntity;
use App\Modules\WorkEntity\Domain\WorkEntityActionEnum;

class RecordWorkEntityHistoryLogCommand implements Command
{
    private WorkEntity $workEntity;

    private WorkEntityActionEnum $action;

    public function __construct(WorkEntity $workEntity, WorkEntityActionEnum $action)
    {
        $this->workEntity = $workEntity;
        $this->action = $action;
    }

    public function workEntity(): WorkEntity
    {
        return $this->workEntity;
    }

    public function action(): WorkEntityActionEnum
    {
        return $this->action;
    }
}
