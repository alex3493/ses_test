<?php
declare(strict_types=1);

namespace App\Modules\WorkEntity\Application\WorkEntityList;

use App\Modules\Shared\Domain\Bus\Query\Query;
use Doctrine\Common\Collections\Order;

class WorkEntityListQuery implements Query
{
    private string $userId;

    private int $numPage;

    private int $limit;

    private string $orderBy;

    private Order $orderType;

    private bool $withDeleted;

    /**
     * @param string $userId
     * @param int $numPage
     * @param int $limit
     * @param string $orderBy
     * @param string $orderType
     * @param bool $withDeleted
     */
    public function __construct(
        string $userId,
        int $numPage,
        int $limit,
        string $orderBy = 'startDate',
        string $orderType = 'DESC',
        bool $withDeleted = false
    ) {
        $this->userId = $userId;
        $this->numPage = $numPage;
        $this->limit = $limit;
        $this->orderBy = $orderBy;
        $this->orderType = strtoupper($orderType) == 'DESC' ? Order::Descending : Order::Ascending;
        $this->withDeleted = $withDeleted;
    }

    public function userId(): string
    {
        return $this->userId;
    }

    public function numPage(): int
    {
        return $this->numPage;
    }

    public function limit(): int
    {
        return $this->limit;
    }

    public function orderBy(): string
    {
        return $this->orderBy;
    }

    public function orderType(): Order
    {
        return $this->orderType;
    }

    public function withDeleted(): bool
    {
        return $this->withDeleted;
    }


}
