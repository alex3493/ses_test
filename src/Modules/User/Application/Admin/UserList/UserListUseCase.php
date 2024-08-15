<?php
declare(strict_types=1);

namespace App\Modules\User\Application\Admin\UserList;

use App\Modules\Shared\Application\Contract\RequestInterface;
use App\Modules\Shared\Application\Contract\UseCaseInterface;
use App\Modules\User\Domain\Contract\UserServiceInterface;

class UserListUseCase implements UseCaseInterface
{
    private UserServiceInterface $service;

    public function __construct(UserServiceInterface $service)
    {
        $this->service = $service;
    }

    public function run(RequestInterface $request): UserListResponse
    {
        /** @var UserListRequest $request */
        $list = $this->service->list($request->numPage, $request->limit, $request->orderBy, $request->orderType,
            $request->withDeleted);

        $response = new UserListResponse();

        $response->items = $list['items'];
        $response->totalItems = $list['totalItems'];
        $response->totalPages = $list['totalPages'];

        return $response;
    }
}