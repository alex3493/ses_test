<?php
declare(strict_types=1);

namespace App\Modules\WorkEntity\Application\CreateOrUpdateWorkEntity;

use App\Modules\Shared\Domain\Bus\Command\Command;
use App\Modules\WorkEntity\Domain\WorkEntityActionEnum;

class CreateOrUpdateWorkEntityCommand implements Command
{
    private string $userId;

    private WorkEntityActionEnum $action;

    /**
     * @param string $userId
     * @param WorkEntityActionEnum $action
     */
    public function __construct(string $userId, WorkEntityActionEnum $action)
    {
        $this->userId = $userId;
        $this->action = $action;
    }

    public function userId(): string
    {
        return $this->userId;
    }

    public function action(): WorkEntityActionEnum
    {
        return $this->action;
    }


}