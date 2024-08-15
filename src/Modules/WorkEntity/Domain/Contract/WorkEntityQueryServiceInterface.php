<?php
declare(strict_types=1);

namespace App\Modules\WorkEntity\Domain\Contract;

use App\Modules\WorkEntity\Domain\WorkEntity;
use Doctrine\Common\Collections\Order;

interface WorkEntityQueryServiceInterface
{
    public function listForUser(
        string $userId,
        int $numPage,
        int $limit,
        string $orderBy,
        Order $orderType,
        bool $withDeleted
    ): array;

    public function findById(string $id): ?WorkEntity;

}