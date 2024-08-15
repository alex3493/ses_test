<?php
declare(strict_types=1);

namespace App\Modules\User\Application\AuthUser\UpdateUser;

use App\Modules\Shared\Application\Contract\RequestInterface;

class UpdateUserRequest implements RequestInterface
{
    public string $id;

    public ?string $name;

    public function __construct(string $id, ?string $name)
    {
        $this->id = $id;
        $this->name = $name;
    }
}
