<?php
declare(strict_types=1);

namespace App\Modules\User\Application\Admin\AdminUpdateUser;

use App\Modules\Shared\Application\Contract\RequestInterface;
use App\Modules\Shared\Application\Contract\UseCaseInterface;
use App\Modules\User\Domain\Contract\UserServiceInterface;

class AdminUpdateUserUseCase implements UseCaseInterface
{
    private UserServiceInterface $service;

    public function __construct(UserServiceInterface $service)
    {
        $this->service = $service;
    }

    public function run(RequestInterface $request): AdminUpdateUserResponse
    {
        /** @var AdminUpdateUserRequest $request */
        $user = $this->service->adminUpdate($request->id, $request->email, $request->password, $request->name,
            $request->roles);

        $response = new AdminUpdateUserResponse();
        $response->user = $user;

        return $response;
    }
}