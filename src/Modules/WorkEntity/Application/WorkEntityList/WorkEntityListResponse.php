<?php
declare(strict_types=1);

namespace App\Modules\WorkEntity\Application\WorkEntityList;

use App\Modules\Shared\Domain\Bus\Contract\QueryResponse;
use App\Modules\WorkEntity\Domain\WorkEntity;
use Doctrine\ORM\Tools\Pagination\Paginator;

class WorkEntityListResponse implements QueryResponse
{
    /** @var WorkEntity[]|Paginator $items */
    public array|Paginator $items;

    public int $totalPages;

    public int $totalItems;
}