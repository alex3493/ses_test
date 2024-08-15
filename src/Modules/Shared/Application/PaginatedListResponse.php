<?php
declare(strict_types=1);

namespace App\Modules\Shared\Application;

use App\Modules\Shared\Application\Contract\ResponseInterface;
use App\Modules\Shared\Domain\Bus\Contract\QueryResponse;
use Doctrine\ORM\Tools\Pagination\Paginator;

class PaginatedListResponse implements ResponseInterface, QueryResponse
{
    public array|Paginator $items;

    public int $totalPages;

    public int $totalItems;
}