<?php
declare(strict_types=1);

namespace App\Modules\User\Domain;

use App\Modules\Shared\Domain\Contract\SoftDeleteAwareEntityInterface;
use App\Modules\Shared\Domain\Event\DomainEventAwareEntity;
use App\Modules\Shared\Domain\Exception\UnprocessableEntityDomainException;
use App\Modules\Shared\Domain\ValueObject\Email;
use App\Modules\Shared\Domain\ValueObject\EntityId;
use App\Modules\User\Domain\Event\UserSoftDeletedDomainEvent;
use App\Modules\WorkEntity\Domain\WorkEntity;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

class User extends DomainEventAwareEntity implements SoftDeleteAwareEntityInterface
{
    private string $id;

    private string $email;

    private ?string $password;

    private ?string $name;

    /**
     * @var array<string>
     */
    private array $roles;

    /**
     * @var Collection<WorkEntity>
     */
    private Collection $workEntities;

    /**
     * @var Collection<AuthToken>
     */
    private Collection $authTokens;

    private \DateTime $createdAt;

    private ?\DateTime $updatedAt;

    private ?\DateTime $deletedAt;

    public function __construct(
        EntityId $id,
        Email $email,
        string $password,
        ?string $name,
        array $roles,
        \DateTime $createdAt,
        ?\DateTime $updatedAt = null,
        ?\DateTime $deletedAt = null
    ) {
        $this->id = $id->getValue();
        $this->email = $email->getValue();
        $this->password = $password;
        $this->name = $name;
        $this->roles = $roles;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
        $this->deletedAt = $deletedAt;

        $this->workEntities = new ArrayCollection();
        $this->authTokens = new ArrayCollection();
    }

    /**
     * @param string $email
     * @param string $password
     * @param string|null $name
     * @param array $roles
     * @return User
     * @throws UnprocessableEntityDomainException
     */
    public static function create(
        string $email,
        string $password,
        ?string $name,
        array $roles = []
    ): User {
        return new self(EntityId::create(), new Email($email), $password, $name, $roles, new \DateTime());
    }

    /**
     * @return string|null
     */
    public function getId(): ?string
    {
        return $this->id;
    }

    /**
     * @return string
     */
    public function getEmail(): string
    {
        return $this->email;
    }

    /**
     * @param Email $email
     * @return $this
     */
    public function setEmail(Email $email): User
    {
        $this->email = $email->getValue();

        return $this;
    }

    /**
     * @return string|null
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    /**
     * @param string|null $password
     * @return $this
     */
    public function setPassword(?string $password): self
    {
        $this->password = $password;

        return $this;
    }

    /**
     * @return string|null
     */
    public function getName(): ?string
    {
        return $this->name;
    }

    /**
     * @param string|null $name
     * @return $this
     */
    public function setName(?string $name): User
    {
        $this->name = $name;

        return $this;
    }

    /**
     * @return array
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // Guarantee every user at least has ROLE_USER.
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    /**
     * @param array $roles
     * @return $this
     */
    public function setRoles(array $roles): self
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @return string
     */
    public function getRole(): string
    {
        return $this->getRoles()[0];
    }

    /**
     * @return int
     */
    public function getWorkEntitiesCount(): int
    {
        return $this->workEntities->count();
    }

    /**
     * @return Collection
     */
    public function getAuthTokens(): Collection
    {
        // Regular getter.
        // return $this->authTokens;

        /** @link https://github.com/api-platform/core/issues/285 */

        // Workaround: make sure we always get a plain array collection.
        // ArrayCollection::removeElement() method may introduce wrong indices in resulting
        // normalized array.
        // We have to find a better solution and revert immediately if we find cases when
        // $this->authTokens is a PersistentCollection at this point. The code below may
        // totally break persistent collections...
        return new ArrayCollection(array_values($this->authTokens->toArray()));
    }

    // Reserved for cases when we have to reinit collection just before normalizing result.
    //public function importAuthTokens(array $authTokens): void
    //{
    //    $this->authTokens = new ArrayCollection(array_values($authTokens));
    //}

    /**
     * @param AuthToken $authToken
     * @return $this
     */
    public function addAuthToken(AuthToken $authToken): self
    {
        $this->authTokens->add($authToken);

        return $this;
    }

    /**
     * @param AuthToken $authToken
     * @return $this
     */
    public function removeAuthToken(AuthToken $authToken): self
    {
        $this->authTokens->removeElement($authToken);

        return $this;
    }

    /**
     * @return $this
     */
    public function removeAllAuthTokens(): self
    {
        $this->authTokens->clear();

        return $this;
    }

    /**
     * @return \DateTime
     */
    public function getCreatedAt(): \DateTime
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTime
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTime $updatedAt): User
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    public function getDeletedAt(): ?\DateTime
    {
        return $this->deletedAt;
    }

    public function setDeletedAt(?\DateTime $deletedAt): User
    {
        $this->deletedAt = $deletedAt;
        return $this;
    }

    public function isSoftDeleted(): bool
    {
        return !is_null($this->deletedAt);
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    /**
     * @return string
     */
    public function getDisplayName(): string
    {
        $name = $this->name;

        if (empty(trim($name))) {
            $name = $this->email;
        }

        return trim($name);
    }

    /**
     * @return $this
     */
    public function softDelete(): User
    {
        $this->deletedAt = new \DateTime();

        $this->record(new UserSoftDeletedDomainEvent($this));

        return $this;
    }

    public function unDelete(): User
    {
        $this->deletedAt = null;

        return $this;
    }
}
