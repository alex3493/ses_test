<?php

namespace App\Modules\WorkEntity\Domain\Contract;

use App\Modules\WorkEntity\Domain\WorkEntityHistoryLog;

interface WorkEntityHistoryLogRepositoryInterface
{
    public function save(WorkEntityHistoryLog $workEntityHistoryLogEntry): void;

    public function clear(): void;
}
