<?php
declare(strict_types=1);

namespace App\Modules\WorkEntity\Application\Admin\ForceDeleteWorkEntity;

use App\Modules\Shared\Application\MessageResponse;
use App\Modules\Shared\Domain\Bus\Command\CommandHandler;
use App\Modules\WorkEntity\Domain\Contract\WorkEntityCommandServiceInterface;

class ForceDeleteWorkHistoryCommandHandler implements CommandHandler
{
    private WorkEntityCommandServiceInterface $service;

    public function __construct(WorkEntityCommandServiceInterface $service)
    {
        $this->service = $service;
    }

    public function __invoke(ForceDeleteWorkEntityCommand $command): MessageResponse
    {
        $this->service->forceDelete($command->id());

        return new MessageResponse('Work entity successfully deleted.');
    }
}
