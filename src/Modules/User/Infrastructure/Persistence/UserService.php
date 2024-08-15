<?php
declare(strict_types=1);

namespace App\Modules\User\Infrastructure\Persistence;

use App\Modules\Shared\Domain\Exception\NotFoundDomainException;
use App\Modules\Shared\Domain\Exception\UnprocessableEntityDomainException;
use App\Modules\Shared\Domain\Exception\ValidationException;
use App\Modules\Shared\Domain\ValueObject\Email;
use App\Modules\User\Domain\Contract\UserServiceInterface;
use App\Modules\User\Domain\RefreshToken;
use App\Modules\User\Domain\User;
use App\Modules\User\Infrastructure\Persistence\Doctrine\UserRepository;
use App\Modules\User\Infrastructure\Security\AuthUser;
use Doctrine\Common\Collections\Order;
use Doctrine\ORM\Query\QueryException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class UserService implements UserServiceInterface
{
    private UserRepository $repository;

    private UserPasswordHasherInterface $passwordHasher;

    private ValidatorInterface $validator;

    public function __construct(
        UserRepository $repository,
        UserPasswordHasherInterface $passwordHasher,
        ValidatorInterface $validator,
    ) {
        $this->repository = $repository;
        $this->passwordHasher = $passwordHasher;
        $this->validator = $validator;
    }

    /**
     * @param string $email
     * @param string|null $password
     * @param string|null $name
     * @param array $roles
     * @return User
     * @throws UnprocessableEntityDomainException
     * @throws ValidationException
     */
    public function create(
        string $email,
        ?string $password,
        ?string $name,
        array $roles = []
    ): User {
        // If no user roles provided we always add default user role.
        if (empty($roles)) {
            $roles = ['ROLE_USER'];
        }

        $user = User::create($email, $password, $name, $roles);

        $errors = $this->validator->validate($user);
        if (count($errors) > 0) {
            throw new ValidationException($errors);
        }

        $authUser = new AuthUser($user);

        $hashedPassword = $this->passwordHasher->hashPassword($authUser, $password);
        $user->setPassword($hashedPassword);

        $this->repository->save($user);

        return $user;
    }

    /**
     * @param string $id
     * @param string|null $name
     * @return User
     * @throws NotFoundDomainException|\Doctrine\ORM\Exception\NotSupported
     */
    public function update(string $id, ?string $name): User
    {
        $user = $this->repository->find($id);
        $this->repository->refresh($user);

        if (is_null($user)) {
            throw new NotFoundDomainException('User not found');
        }

        $user->setName($name);

        $this->repository->save($user);

        return $user;
    }

    /**
     * @param string $id
     * @return void
     * @throws NotFoundDomainException
     * @throws \Doctrine\ORM\Exception\NotSupported
     */
    public function logout(string $id): void
    {
        /** @var User $user */
        $user = $this->repository->find($id);
        $this->repository->refresh($user);

        if (is_null($user)) {
            throw new NotFoundDomainException('User not found');
        }

        /** @var \App\Modules\User\Domain\Contract\RefreshTokenRepositoryInterface $refreshTokenRepository */
        $refreshTokenRepository = $this->repository->getRelatedRepository(RefreshToken::class);

        $tokens = $refreshTokenRepository->findByUser($user->getUserIdentifier());
        foreach ($tokens as $token) {
            $refreshTokenRepository->delete($token);
        }
    }

    /**
     * @param string $id
     * @return void
     * @throws NotFoundDomainException
     */
    public function delete(string $id): void
    {
        $user = $this->repository->find($id);

        if (is_null($user)) {
            throw new NotFoundDomainException('User not found');
        }

        // Delete from repository.
        $this->repository->delete($user);
    }

    /**
     * @param string $id
     * @return User
     * @throws NotFoundDomainException
     * @throws \Doctrine\ORM\Exception\NotSupported
     */
    public function softDelete(string $id): User
    {
        $user = $this->repository->find($id);

        if (is_null($user)) {
            throw new NotFoundDomainException('User not found');
        }

        $user->softDelete();

        $this->repository->save($user);

        return $user;
    }

    /**
     * @param string $id
     * @return void
     * @throws NotFoundDomainException
     */
    public function forceDelete(string $id): void
    {
        $user = $this->repository->find($id);

        if (is_null($user)) {
            throw new NotFoundDomainException('User not found');
        }

        $this->repository->delete($user);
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
        string $orderBy,
        Order $orderType,
        bool $withDeleted
    ): array {
        return $this->repository->list($numPage, $limit, $orderBy, $orderType, $withDeleted);
    }

    /**
     * @param string $id
     * @param string $email
     * @param string|null $name
     * @param string|null $password
     * @param array $roles
     * @return User
     * @throws \App\Modules\Shared\Domain\Exception\NotFoundDomainException
     * @throws \App\Modules\Shared\Domain\Exception\UnprocessableEntityDomainException
     * @throws \App\Modules\Shared\Domain\Exception\ValidationException
     */
    public function adminUpdate(string $id, string $email, ?string $name, ?string $password, array $roles): User
    {
        /** @var User $user */
        $user = $this->repository->find($id);
        $this->repository->refresh($user);

        if (is_null($user)) {
            throw new NotFoundDomainException('User not found');
        }

        $user->setEmail(new Email($email));
        $user->setName($name);
        $user->setRoles($roles);

        $errors = $this->validator->validate($user);
        if (count($errors) > 0) {
            throw new ValidationException($errors);
        }

        // Only update password if provided.
        if (!empty($password)) {
            $authUser = new AuthUser($user);

            $hashedPassword = $this->passwordHasher->hashPassword($authUser, $password);
            $user->setPassword($hashedPassword);
        }

        $this->repository->save($user);

        return $user;
    }

    public function save(User $user): User
    {
        $this->repository->save($user);

        return $user;
    }

    public function findByEmail(string $email): ?User
    {
        return $this->repository->findOneBy(['email' => $email]);
    }

    public function findById(string $id): ?User
    {
        return $this->repository->find($id);
    }

    public function freshUserById(string $id): ?User
    {
        $user = $this->repository->find($id);
        $this->repository->refresh($user);

        return $user;
    }

}
