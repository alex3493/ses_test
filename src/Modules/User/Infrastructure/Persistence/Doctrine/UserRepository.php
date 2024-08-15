<?php
declare(strict_types=1);

namespace App\Modules\User\Infrastructure\Persistence\Doctrine;

use App\Modules\Shared\Infrastructure\Persistence\Trait\PaginatedRepositoryTrait;
use App\Modules\Shared\Infrastructure\Persistence\Trait\RelatedRepositoryTrait;
use App\Modules\User\Domain\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\Criteria;
use Doctrine\Common\Collections\Order;
use Doctrine\ORM\Query\QueryException;
use Doctrine\Persistence\ManagerRegistry;

class UserRepository extends ServiceEntityRepository
{
    use RelatedRepositoryTrait;
    use PaginatedRepositoryTrait;

    private array $orderByAccepted = [
        'id' => ['u.id'],
        'name' => ['u.name', 'u.email'],
        'email' => ['u.email'],
        'createdAt' => ['u.createdAt'],
    ];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * @param User $user
     * @return void
     */
    public function save(User $user): void
    {
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    /**
     * @param int $numPage
     * @param int $limit
     * @param string $orderBy
     * @param Order $orderType
     * @param bool $withDeleted
     * @return array
     * @throws QueryException
     */
    public function list(
        int $numPage,
        int $limit,
        string $orderBy = 'name',
        Order $orderType = Order::Ascending,
        bool $withDeleted = false
    ): array {
        $qb = $this->createQueryBuilder('u');

        $criteria = Criteria::create();

        $this->addSelectedOrder($criteria, $orderBy, $orderType, $this->orderByAccepted);

        if ($withDeleted) {
            $this->_em->getFilters()->disable('softDeleted');
        }

        $qb->addCriteria($criteria);

        return $this->getItemsAndTotalsFromQueryBuilder($qb, $numPage, $limit);
    }

    public function delete(User $user): void
    {
        $this->getEntityManager()->remove($user);
        $this->getEntityManager()->flush();
    }

    public function refresh(User $user): void
    {
        $this->getEntityManager()->refresh($user);
    }
}
