<?php
declare(strict_types=1);

namespace App\Modules\User\Application\Admin\AdminUpdateUser;

use App\Modules\Shared\Application\ValidatedRequest;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class AdminUpdateUserRequest extends ValidatedRequest
{
    public string $id;

    public string $email;

    public string $password;

    public ?string $name;

    public array $roles;

    public function __construct(
        ValidatorInterface $validator,
        string $id,
        string $email,
        string $password,
        ?string $name,
        array $roles = []
    ) {
        parent::__construct($validator);

        $this->id = $id;
        $this->email = $email;
        $this->password = $password;
        $this->name = $name;
        $this->roles = $roles;
    }
}