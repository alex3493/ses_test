<?php
declare(strict_types=1);

namespace App\Modules\Shared\Domain\Bus\Command;

use App\Modules\Shared\Domain\Bus\Contract\CommandResponse;

interface CommandBus
{
    /**
     * @param \App\Modules\Shared\Domain\Bus\Command\Command|\App\Modules\Shared\Domain\Bus\Command\AsyncCommand $command
     * @return \App\Modules\Shared\Domain\Bus\Contract\CommandResponse|null
     */
    public function dispatch(Command|AsyncCommand $command): ?CommandResponse;
}
