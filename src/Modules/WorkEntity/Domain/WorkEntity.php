<?php
declare(strict_types=1);

namespace App\Modules\WorkEntity\Domain;

use App\Modules\Shared\Domain\Contract\SoftDeleteAwareEntityInterface;
use App\Modules\Shared\Domain\Event\DomainEventAwareEntity;
use App\Modules\Shared\Domain\ValueObject\EntityId;
use App\Modules\User\Domain\User;
use App\Modules\WorkEntity\Domain\Event\WorkEntityClosedDomainEvent;
use App\Modules\WorkEntity\Domain\Event\WorkEntityDeletedDomainEvent;
use App\Modules\WorkEntity\Domain\Event\WorkEntityOpenDomainEvent;

class WorkEntity extends DomainEventAwareEntity implements SoftDeleteAwareEntityInterface
{
    private string $id;

    private User $user;

    private \DateTime $startDate;

    private ?\DateTime $endDate;

    private \DateTime $createdAt;

    private ?\DateTime $updatedAt;

    private ?\DateTime $deletedAt;

    /**
     * @param EntityId $id
     * @param User $user
     * @param \DateTime $startDate
     * @param \DateTime|null $endDate
     * @param \DateTime $createdAt
     * @param \DateTime|null $updatedAt
     * @param \DateTime|null $deletedAt
     */
    public function __construct(
        EntityId $id, User $user, \DateTime $startDate, ?\DateTime $endDate, \DateTime $createdAt,
        ?\DateTime $updatedAt = null, ?\DateTime $deletedAt = null
    ) {
        $this->id = $id->getValue();
        $this->user = $user;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
        $this->deletedAt = $deletedAt;
    }

    public static function create(User $user, \DateTime $startDate): WorkEntity
    {
        $workEntity = new self(EntityId::create(), $user, $startDate, null, new \DateTime());
        $workEntity->record(new WorkEntityOpenDomainEvent($workEntity));

        return $workEntity;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function setUser(User $user): WorkEntity
    {
        $this->user = $user;

        return $this;
    }

    public function getStartDate(): \DateTime
    {
        return $this->startDate;
    }

    public function setStartDate(\DateTime $startDate): WorkEntity
    {
        $this->startDate = $startDate;

        return $this;
    }

    public function getEndDate(): ?\DateTime
    {
        return $this->endDate;
    }

    public function setEndDate(?\DateTime $endDate): WorkEntity
    {
        $this->endDate = $endDate;

        return $this;
    }

    public function close(): WorkEntity
    {
        $this->endDate = new \DateTime();

        $this->record(new WorkEntityClosedDomainEvent($this));

        return $this;
    }

    public function isOpen(): bool
    {
        return is_null($this->endDate);
    }

    public function getCreatedAt(): \DateTime
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTime
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTime $updatedAt): WorkEntity
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getDeletedAt(): ?\DateTime
    {
        return $this->deletedAt;
    }

    public function setDeletedAt(?\DateTime $deletedAt): WorkEntity
    {
        $this->deletedAt = $deletedAt;

        return $this;
    }

    public function delete(): WorkEntity
    {
        $this->deletedAt = new \DateTime();

        $this->record(new WorkEntityDeletedDomainEvent($this));

        return $this;
    }

    public function isSoftDeleted(): bool
    {
        return ! is_null($this->deletedAt);
    }

    public function setUpdatedAtNow(): void
    {
        $this->updatedAt = new \DateTime();
    }
}
