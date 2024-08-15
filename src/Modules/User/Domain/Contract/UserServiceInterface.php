<?php
declare(strict_types=1);

namespace App\Modules\User\Domain\Contract;

use App\Modules\User\Domain\User;
use Doctrine\Common\Collections\Order;

interface UserServiceInterface
{
    public function create(
        string $email,
        ?string $password,
        ?string $name,
        array $roles = []
    ): User;

    public function update(string $id, ?string $name): User;

    public function logout(string $id): void;

    public function delete(string $id): void;

    public function softDelete(string $id): User;

    public function forceDelete(string $id): void;

    public function list(
        int $numPage,
        int $limit,
        string $orderBy,
        Order $orderType,
        bool $withDeleted
    ): array;

    public function adminUpdate(string $id, string $email, ?string $name, ?string $password, array $roles): User;

    public function save(User $user): User;

    public function findByEmail(string $email): ?User;

    public function findById(string $id): ?User;

    public function freshUserById(string $id): ?User;
}
