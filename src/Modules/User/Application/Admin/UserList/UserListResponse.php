<?php
declare(strict_types=1);

namespace App\Modules\User\Application\Admin\UserList;

use App\Modules\Shared\Application\Contract\ResponseInterface;
use App\Modules\User\Domain\User;
use Doctrine\ORM\Tools\Pagination\Paginator;

class UserListResponse implements ResponseInterface
{
    /** @var User[]|Paginator $items */
    public array|Paginator $items;

    public int $totalPages;

    public int $totalItems;
}