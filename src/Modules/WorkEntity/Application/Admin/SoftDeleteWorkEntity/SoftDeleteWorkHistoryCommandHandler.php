<?php
declare(strict_types=1);

namespace App\Modules\WorkEntity\Application\Admin\SoftDeleteWorkEntity;

use App\Modules\Shared\Domain\Bus\Command\CommandHandler;
use App\Modules\WorkEntity\Domain\Contract\WorkEntityCommandServiceInterface;

class SoftDeleteWorkHistoryCommandHandler implements CommandHandler
{
    private WorkEntityCommandServiceInterface $service;

    public function __construct(WorkEntityCommandServiceInterface $service)
    {
        $this->service = $service;
    }

    public function __invoke(SoftDeleteWorkEntityCommand $command): SoftDeleteWorkEntityResponse
    {
        $workEntity = $this->service->softDelete($command->id());

        $response = new SoftDeleteWorkEntityResponse();
        $response->workEntity = $workEntity;

        return $response;
    }
}
