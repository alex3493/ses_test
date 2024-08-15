<?php
declare(strict_types=1);

namespace App\Modules\WorkEntity\Infrastructure\Persistence;

use App\Modules\WorkEntity\Domain\Contract\WorkEntityQueryServiceInterface;
use App\Modules\WorkEntity\Domain\WorkEntity;
use App\Modules\WorkEntity\Infrastructure\Persistence\Doctrine\WorkEntityRepository;
use Doctrine\Common\Collections\Order;

class WorkEntityQueryService implements WorkEntityQueryServiceInterface
{
    private WorkEntityRepository $repository;

    public function __construct(WorkEntityRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * @param string $userId
     * @param int $numPage
     * @param int $limit
     * @param string $orderBy
     * @param Order $orderType
     * @param bool $withDeleted
     * @return array
     * @throws \Doctrine\ORM\Query\QueryException
     */
    public function listForUser(
        string $userId,
        int $numPage,
        int $limit,
        string $orderBy,
        Order $orderType,
        bool $withDeleted
    ): array {
        return $this->repository->listForUser($userId, $numPage, $limit, $orderBy, $orderType, $withDeleted);
    }

    /**
     * @param string $id
     * @return WorkEntity|null
     */
    public function findById(string $id): ?WorkEntity
    {
        return $this->repository->findByIdWithoutFilter($id);
    }
}