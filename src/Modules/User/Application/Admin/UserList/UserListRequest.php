<?php
declare(strict_types=1);

namespace App\Modules\User\Application\Admin\UserList;

use App\Modules\Shared\Application\Contract\RequestInterface;
use Doctrine\Common\Collections\Order;

class UserListRequest implements RequestInterface
{
    public int $numPage;

    public int $limit;

    public string $orderBy;

    public Order $orderType;

    public bool $withDeleted = false;

    /**
     * @param int $numPage
     * @param int $limit
     * @param string $orderBy
     * @param string $orderType
     * @param bool $withDeleted
     */
    public function __construct(
        int $numPage = 1,
        int $limit = 15,
        string $orderBy = 'id',
        string $orderType = 'ASC',
        bool $withDeleted = false
    ) {
        $this->numPage = $numPage;
        $this->limit = $limit;
        $this->orderBy = $orderBy;
        $this->orderType = strtoupper($orderType) == 'ASC' ? Order::Ascending : Order::Descending;
        $this->withDeleted = $withDeleted;
    }

}