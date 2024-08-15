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
     * @param WorkEntity $workEntity
     * @param WorkEntityActionEnum $action
     * @param \DateTime $createdAt
     */
    public function __construct(
        EntityId $id,
        WorkEntity $workEntity,
        WorkEntityActionEnum $action,
        \DateTime $createdAt
    ) {
        $this->id = $id->getValue();
        $this->workEntity = $workEntity;
        $this->action = $action;
        $this->createdAt = $createdAt;
        $this->snapshot = $workEntity;
    }

    /**
     * @param WorkEntity $workEntity
     * @param WorkEntityActionEnum $action
     * @return self
     */
    public static function create(WorkEntity $workEntity, WorkEntityActionEnum $action): self
    {
        return new self(EntityId::create(), $workEntity, $action, new \DateTime());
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
     * @return string
     */
    public function getSnapshot(): WorkEntity
    {
        return $this->snapshot;
    }
}
