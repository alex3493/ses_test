<?php
declare(strict_types=1);

namespace App\Modules\WorkEntity\Domain;

use App\Modules\Shared\Domain\ValueObject\EntityId;

class WorkEntityHistoryLog
{
    private string $id;

    private ?WorkEntity $workEntity;

    private WorkEntityActionEnum $action;

    private \DateTime $createdAt;

    private WorkEntity $snapshot;

    /**
     * @param EntityId $id
     * @param \App\Modules\WorkEntity\Domain\WorkEntity|null $workEntity
     * @param WorkEntityActionEnum $action
     * @param \App\Modules\WorkEntity\Domain\WorkEntity $snapshot
     * @param \DateTime $createdAt
     */
    public function __construct(
        EntityId $id, ?WorkEntity $workEntity, WorkEntityActionEnum $action, WorkEntity $snapshot, \DateTime $createdAt
    ) {
        $this->id = $id->getValue();
        $this->workEntity = $workEntity;
        $this->action = $action;
        $this->snapshot = $snapshot;
        $this->createdAt = $createdAt;
    }

    /**
     * @param \App\Modules\WorkEntity\Domain\WorkEntity|null $workEntity
     * @param WorkEntityActionEnum $action
     * @param \App\Modules\WorkEntity\Domain\WorkEntity $snapshot
     * @param \DateTime $createdAt
     * @return self
     */
    public static function create(
        ?WorkEntity $workEntity, WorkEntityActionEnum $action, WorkEntity $snapshot, \DateTime $createdAt
    ): self {
        return new self(EntityId::create(), $workEntity, $action, $snapshot, $createdAt);
    }

    /**
     * @return string
     */
    public function getId(): string
    {
        return $this->id;
    }

    /**
     * @return WorkEntity|null
     */
    public function getWorkEntity(): ?WorkEntity
    {
        return $this->workEntity;
    }

    public function setWorkEntity(?WorkEntity $workEntity): self
    {
        $this->workEntity = $workEntity;

        return $this;
    }

    /**
     * @return WorkEntityActionEnum
     */
    public function getAction(): WorkEntityActionEnum
    {
        return $this->action;
    }

    /**
     * @return \DateTime
     */
    public function getCreatedAt(): \DateTime
    {
        return $this->createdAt;
    }

    /**
     * @return \App\Modules\WorkEntity\Domain\WorkEntity
     */
    public function getSnapshot(): WorkEntity
    {
        return $this->snapshot;
    }
}
