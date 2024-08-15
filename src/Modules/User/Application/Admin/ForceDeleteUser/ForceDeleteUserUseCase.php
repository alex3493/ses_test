<?php
declare(strict_types=1);

namespace App\Modules\User\Application\Admin\ForceDeleteUser;

use App\Modules\Shared\Application\Contract\RequestInterface;
use App\Modules\Shared\Application\Contract\UseCaseInterface;
use App\Modules\Shared\Application\MessageResponse;
use App\Modules\User\Domain\Contract\UserServiceInterface;

class ForceDeleteUserUseCase implements UseCaseInterface
{
    private UserServiceInterface $service;

    public function __construct(UserServiceInterface $service)
    {
        $this->service = $service;
    }

    public function run(RequestInterface $request): MessageResponse
    {
        /** @var ForceDeleteUserRequest $request */
        $this->service->forceDelete($request->userId);

        return new MessageResponse('User successfully deleted.');
    }
}
