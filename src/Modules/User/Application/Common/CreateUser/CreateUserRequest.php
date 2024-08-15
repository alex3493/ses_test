<?php
declare(strict_types=1);

namespace App\Modules\User\Application\Common\CreateUser;

use App\Modules\Shared\Application\ValidatedRequest;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class CreateUserRequest extends ValidatedRequest
{
    public string $email;

    public string $password;

    public string $passwordConfirmation;

    public ?string $name;

    public array $roles;

    public function __construct(
        ValidatorInterface $validator,
        string $email,
        string $password,
        string $passwordConfirmation,
        ?string $name,
        array $roles = []
    ) {
        parent::__construct($validator);

        $this->email = $email;
        $this->password = $password;
        $this->passwordConfirmation = $passwordConfirmation;
        $this->name = $name;
        $this->roles = $roles;
    }
}
