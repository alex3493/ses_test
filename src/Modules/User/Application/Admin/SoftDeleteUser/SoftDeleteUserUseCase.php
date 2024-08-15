<?php
declare(strict_types=1);

namespace App\Modules\User\Application\Admin\SoftDeleteUser;

use App\Modules\Shared\Application\Contract\RequestInterface;
use App\Modules\Shared\Application\Contract\UseCaseInterface;
use App\Modules\Shared\Domain\Event\DomainEventPublisherInterface;
use App\Modules\User\Domain\Contract\UserServiceInterface;

class SoftDeleteUserUseCase implements UseCaseInterface
{
    private UserServiceInterface $service;

    private DomainEventPublisherInterface $publisher;

    public function __construct(UserServiceInterface $service, DomainEventPublisherInterface $publisher)
    {
        $this->service = $service;
        $this->publisher = $publisher;
    }

    public function run(RequestInterface $request): SoftDeleteUserResponse
    {
        /** @var SoftDeleteUserRequest $request */
        $user = $this->service->softDelete($request->userId);

        $this->publisher->publish($user->pullDomainEvents());

        $response = new SoftDeleteUserResponse();
        $response->user = $user;

        return $response;
    }
}