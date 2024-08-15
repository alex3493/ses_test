<?php
declare(strict_types=1);

namespace App\Modules\User\Application\Common\CreateUser;

use App\Modules\Shared\Application\Contract\RequestInterface;
use App\Modules\Shared\Application\Contract\UseCaseInterface;
use App\Modules\User\Domain\Contract\UserServiceInterface;

class CreateUserUseCase implements UseCaseInterface
{
    private UserServiceInterface $service;

    public function __construct(UserServiceInterface $service)
    {
        $this->service = $service;
    }

    public function run(RequestInterface $request): CreateUserResponse
    {
        /** @var CreateUserRequest $request */
        $user = $this->service->create($request->email, $request->password, $request->name, $request->roles);

        $response = new CreateUserResponse();
        $response->user = $user;

        return $response;
    }
}
