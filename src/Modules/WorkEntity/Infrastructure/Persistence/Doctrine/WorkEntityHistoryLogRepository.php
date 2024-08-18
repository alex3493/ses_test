<?php
declare(strict_types=1);

namespace App\Modules\WorkEntity\Infrastructure\Persistence\Doctrine;

use App\Modules\WorkEntity\Domain\Contract\WorkEntityHistoryLogRepositoryInterface;
use App\Modules\WorkEntity\Domain\WorkEntityHistoryLog;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class WorkEntityHistoryLogRepository extends ServiceEntityRepository implements WorkEntityHistoryLogRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WorkEntityHistoryLog::class);
    }

    public function save(WorkEntityHistoryLog $workEntityHistoryLogEntry): void
    {
        $this->getEntityManager()->persist($workEntityHistoryLogEntry);
        $this->getEntityManager()->flush();
    }

    public function delete(WorkEntityHistoryLog $workEntityHistoryLogEntry): void
    {
        $this->getEntityManager()->remove($workEntityHistoryLogEntry);
        $this->getEntityManager()->flush();
    }

    public function clear(): void
    {
        $this->_em->clear();
    }
}
