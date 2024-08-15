<?php
declare(strict_types=1);

namespace App\Modules\WorkEntity\Application\CreateOrUpdateWorkEntity;

use App\Modules\Shared\Domain\Bus\Contract\CommandResponse;
use App\Modules\WorkEntity\Domain\WorkEntity;

class CreateOrUpdateWorkEntityResponse implements CommandResponse
{
    public WorkEntity $workEntity;
}