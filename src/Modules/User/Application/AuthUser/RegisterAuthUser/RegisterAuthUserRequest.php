<?php
declare(strict_types=1);

namespace App\Modules\User\Application\AuthUser\RegisterAuthUser;

use App\Modules\Shared\Application\ValidatedRequest;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class RegisterAuthUserRequest extends ValidatedRequest
{
    public string $email;

    public string $password;

    public string $passwordConfirmation;

    public ?string $name;

    public ?string $deviceName;

    public function __construct(
        ValidatorInterface $validator,
        string $email,
        string $password,
        string $passwordConfirmation,
        ?string $name,
        ?string $deviceName = null
    ) {
        parent::__construct($validator);

        $this->email = $email;
        $this->password = $password;
        $this->passwordConfirmation = $passwordConfirmation;
        $this->name = $name;
        $this->deviceName = $deviceName;
    }
}
