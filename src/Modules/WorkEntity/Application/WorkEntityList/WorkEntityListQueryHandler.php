<?php
declare(strict_types=1);

namespace App\Modules\WorkEntity\Application\WorkEntityList;

use App\Modules\Shared\Domain\Bus\Query\QueryHandler;
use App\Modules\WorkEntity\Domain\Contract\WorkEntityQueryServiceInterface;

class WorkEntityListQueryHandler implements QueryHandler
{
    private WorkEntityQueryServiceInterface $service;

    public function __construct(WorkEntityQueryServiceInterface $service)
    {
        $this->service = $service;
    }

    public function __invoke(WorkEntityListQuery $query): WorkEntityListResponse
    {
        $result = $this->service->listForUser($query->userId(), $query->numPage(), $query->limit(), $query->orderBy(),
            $query->orderType(), $query->withDeleted());

        $response = new WorkEntityListResponse();
        $response->items = $result['items'];
        $response->totalItems = $result['totalItems'];
        $response->totalPages = $result['totalPages'];

        return $response;
    }
}