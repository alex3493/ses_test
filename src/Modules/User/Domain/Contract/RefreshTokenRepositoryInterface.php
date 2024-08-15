<?php
declare(strict_types=1);

namespace App\Modules\User\Domain\Contract;

use App\Modules\User\Domain\RefreshToken;

interface RefreshTokenRepositoryInterface
{
    public function save(RefreshToken $refreshToken): void;

    public function delete(RefreshToken $refreshToken): void;
}
