<?php
declare(strict_types=1);

namespace App\Modules\WorkEntity\Infrastructure\Persistence\Doctrine;

use App\Modules\Shared\Domain\Event\DomainEventPublisherInterface;
use App\Modules\Shared\Infrastructure\Persistence\Trait\PaginatedRepositoryTrait;
use App\Modules\WorkEntity\Domain\WorkEntity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\Criteria;
use Doctrine\Common\Collections\Order;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\Query\QueryException;
use Doctrine\Persistence\ManagerRegistry;

class WorkEntityRepository extends ServiceEntityRepository
{
    use PaginatedRepositoryTrait;

    private DomainEventPublisherInterface $publisher;

    private array $orderByAccepted = [
        'id' => ['w.id'],
        'startDate' => ['w.startDate', 'w.endDate'],
        'endDate' => ['w.endDate', 'w.startDate'],
        'createdAt' => ['w.createdAt'],
        'updatedAt' => ['w.updatedAt'],
    ];

    public function __construct(ManagerRegistry $registry, DomainEventPublisherInterface $publisher)
    {
        parent::__construct($registry, WorkEntity::class);

        $this->publisher = $publisher;
    }

    /**
     * @param string $userId
     * @param int $numPage
     * @param int $limit
     * @param string $orderBy
     * @param Order $orderType
     * @param bool $withDeleted
     * @return array
     * @throws QueryException
     */
    public function listForUser(
        string $userId,
        int $numPage,
        int $limit,
        string $orderBy = 'startDate',
        Order $orderType = Order::Descending,
        bool $withDeleted = false
    ): array {
        $qb = $this->createQueryBuilder('w');

        $criteria = Criteria::create();

        $criteria->andWhere(Criteria::expr()->eq('w.user', $userId));

        if ($withDeleted) {
            $this->_em->getFilters()->disable('softDeleted');
        }

        $this->addSelectedOrder($criteria, $orderBy, $orderType, $this->orderByAccepted);

        $qb->addCriteria($criteria);

        return $this->getItemsAndTotalsFromQueryBuilder($qb, $numPage, $limit);
    }

    /**
     * @param string $id
     * @return WorkEntity|null
     */
    public function findByIdWithoutFilter(string $id): ?WorkEntity
    {
        if ($this->_em->getFilters()->isEnabled('softDeleted')) {
            $this->_em->getFilters()->disable('softDeleted');
        }
        $workEntity = $this->find($id);

        // We are dealing with a global filter, so we have to clean up to avoid side effects.
        $this->_em->getFilters()->enable('softDeleted');

        return $workEntity;
    }

    /**
     * @param WorkEntity $workEntity
     * @return void
     */
    public function save(WorkEntity $workEntity): void
    {
        $this->getEntityManager()->persist($workEntity);
        $this->getEntityManager()->flush();
    }

    /**
     * @param WorkEntity $workEntity
     * @return void
     */
    public function delete(WorkEntity $workEntity): void
    {
        $this->getEntityManager()->remove($workEntity);
        $this->getEntityManager()->flush();
    }

    /**
     * @param string $userId
     * @return WorkEntity|null
     * @throws NonUniqueResultException
     * @throws QueryException
     */
    public function getLatestWorkEntityForUser(string $userId): ?WorkEntity
    {
        $qb = $this->createQueryBuilder('w');

        $criteria = Criteria::create()->orderBy(['w.startDate' => Order::Descending]);

        $criteria->andWhere(Criteria::expr()->eq('w.user', $userId));

        $qb->addCriteria($criteria);

        return $qb->getQuery()->setMaxResults(1)->getOneOrNullResult();
    }

    public function softDeleteForUser(string $userId): int
    {
        $batchSize = 20;
        $i = 0;
        $domainEvents = [];
        $q = $this->_em->createQuery('SELECT w from App\Modules\WorkEntity\Domain\WorkEntity w WHERE w.user = :userId ORDER BY w.startDate DESC')->setParameter('userId',
            $userId);
        foreach ($q->toIterable() as $workEntity) {
            /** @var WorkEntity $workEntity */
            $workEntity->delete();
            $domainEvents = array_merge($domainEvents, $workEntity->pullDomainEvents());
            ++$i;
            if (($i % $batchSize) === 0) {
                $this->_em->flush();
                $this->_em->clear();
                $this->publisher->publish($domainEvents);
                $domainEvents = [];
            }

        }
        $this->_em->flush();
        $this->publisher->publish($domainEvents);

        return $i;

        // Superfast and easy approach, but we lose history log updates here.
//        $q = $this->_em
//            ->createQuery('UPDATE App\Modules\WorkEntity\Domain\WorkEntity w set w.deletedAt = :now WHERE w.user = :userId')
//            ->setParameter('userId', $userId)->setParameter('now', new \DateTime());
//        return $q->execute();
    }
}