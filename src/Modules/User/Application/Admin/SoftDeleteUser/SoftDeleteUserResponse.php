<?php
declare(strict_types=1);

namespace App\Modules\User\Application\Admin\SoftDeleteUser;

use App\Modules\Shared\Application\Contract\ResponseInterface;
use App\Modules\User\Domain\User;

class SoftDeleteUserResponse implements ResponseInterface
{
    public User $user;
}