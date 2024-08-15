<?php
declare(strict_types=1);

namespace App\Modules\User\Application\AuthUser\ChangePassword;

use App\Modules\Shared\Application\Contract\RequestInterface;
use App\Modules\Shared\Application\Contract\UseCaseInterface;
use App\Modules\User\Domain\Contract\AuthUserServiceInterface;

class ChangePasswordUseCase implements UseCaseInterface
{
    private AuthUserServiceInterface $service;

    public function __construct(AuthUserServiceInterface $service)
    {
        $this->service = $service;
    }

    public function run(RequestInterface $request): ChangePasswordResponse
    {
        /** @var ChangePasswordRequest $request */
        $user = $this->service->changePassword($request->id, $request->currentPassword, $request->password);

        $response = new ChangePasswordResponse();

        $response->user = $user;

        return $response;
    }
}
