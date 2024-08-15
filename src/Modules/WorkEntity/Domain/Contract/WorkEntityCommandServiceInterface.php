<?php
declare(strict_types=1);

namespace App\Modules\WorkEntity\Domain\Contract;

use App\Modules\WorkEntity\Domain\WorkEntity;
use App\Modules\WorkEntity\Domain\WorkEntityActionEnum;

interface WorkEntityCommandServiceInterface
{
    public function createOrUpdate(string $userId, WorkEntityActionEnum $action): WorkEntity;

    public function softDeleteForUser(string $userId): int;

    public function softDelete(string $id): WorkEntity;

    public function forceDelete(string $id): void;
}
