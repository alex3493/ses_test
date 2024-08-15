<?php
declare(strict_types=1);

namespace App\Modules\WorkEntity\Application\CreateOrUpdateWorkEntity;

use App\Modules\Shared\Domain\Bus\Command\CommandHandler;
use App\Modules\WorkEntity\Domain\Contract\WorkEntityCommandServiceInterface;

class CreateOrUpdateWorkEntityCommandHandler implements CommandHandler
{
    private WorkEntityCommandServiceInterface $service;

    public function __construct(WorkEntityCommandServiceInterface $service)
    {
        $this->service = $service;
    }

    public function __invoke(CreateOrUpdateWorkEntityCommand $command): CreateOrUpdateWorkEntityResponse
    {
        $response = new CreateOrUpdateWorkEntityResponse();
        $response->workEntity = $this->service->createOrUpdate($command->userId(), $command->action());

        return $response;
    }

}