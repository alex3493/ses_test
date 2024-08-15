<?php
declare(strict_types=1);

namespace App\EntryPoint\Http\Controller;

use App\EntryPoint\Http\Contract\AbstractApiController;
use App\Modules\Shared\Domain\Exception\BadRequestDomainException;
use App\Modules\User\Application\Admin\AdminUpdateUser\AdminUpdateUserRequest;
use App\Modules\User\Application\Admin\AdminUpdateUser\AdminUpdateUserUseCase;
use App\Modules\User\Application\Admin\ForceDeleteUser\ForceDeleteUserRequest;
use App\Modules\User\Application\Admin\ForceDeleteUser\ForceDeleteUserUseCase;
use App\Modules\User\Application\Admin\SoftDeleteUser\SoftDeleteUserRequest;
use App\Modules\User\Application\Admin\SoftDeleteUser\SoftDeleteUserUseCase;
use App\Modules\User\Application\Admin\UserList\UserListRequest;
use App\Modules\User\Application\Admin\UserList\UserListUseCase;
use App\Modules\User\Application\Common\CreateUser\CreateUserRequest;
use App\Modules\User\Application\Common\CreateUser\CreateUserUseCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/admin')]
class AdminUserController extends AbstractApiController
{
    /**
     * @param Request $request
     * @param UserListUseCase $useCase
     * @return JsonResponse
     */
    #[Route('/users', name: 'admin-user-list', methods: ['GET'])]
    public function index(Request $request, UserListUseCase $useCase): JsonResponse
    {
        $useCaseRequest = new UserListRequest($request->query->getInt('page', 1), $request->query->getInt('limit', 15),
            $request->query->getString('orderBy', 'name'), $request->query->getString('orderType', 'ASC'),
            $request->query->getBoolean('withDeleted', false));

        $response = $useCase->run($useCaseRequest);

        $data = $this->serializer->serialize([
            'items' => $response->items,
            'totalPages' => $response->totalPages,
            'totalItems' => $response->totalItems,
        ], 'json', ['groups' => ['user', 'user-tokens']]);

        return $this->jsonResponse($data);
    }

    /**
     * @param Request $request
     * @param CreateUserUseCase $useCase
     * @return JsonResponse
     * @throws BadRequestDomainException
     */
    #[Route('/users', name: 'admin-user-create', methods: ['POST'])]
    public function create(Request $request, CreateUserUseCase $useCase): JsonResponse
    {
        $jsonData = $this->getRequestData($request, [
            'email',
            'password',
            'name',
            'role',
        ], [
            'email',
            'password',
        ]);

        $useCaseRequest = new CreateUserRequest($this->validator, $jsonData['email'], $jsonData['password'],
            // When admin creates a user there is no need for password confirmation.
            $jsonData['password'], $jsonData['name'], $jsonData['role'] ? [$jsonData['role']] : []);

        $response = $useCase->run($useCaseRequest);

        $data = $this->serializer->serialize([
            'user' => $response->user,
        ], 'json', ['groups' => ['user']]);

        return $this->jsonResponse($data);
    }

    /**
     * @param Request $request
     * @param string $userId
     * @param AdminUpdateUserUseCase $useCase
     * @return JsonResponse
     * @throws BadRequestDomainException
     */
    #[Route('/user/{userId}', name: 'admin-user-update', methods: ['PATCH'])]
    public function update(Request $request, string $userId, AdminUpdateUserUseCase $useCase): JsonResponse
    {
        $jsonData = $this->getRequestData($request, [
            'email',
            'password',
            'name',
            'role',
        ], [
            'email',
        ]);

        $useCaseRequest = new AdminUpdateUserRequest($this->validator, $userId, $jsonData['email'], $jsonData['name'],
            $jsonData['password'], $jsonData['role'] ? [$jsonData['role']] : []);

        $response = $useCase->run($useCaseRequest);

        $data = $this->serializer->serialize([
            'user' => $response->user,
        ], 'json', ['groups' => ['user']]);

        return $this->jsonResponse($data);
    }

    /**
     * @param string $userId
     * @param SoftDeleteUserUseCase $useCase
     * @return JsonResponse
     * @throws BadRequestDomainException
     * @throws \App\Modules\Shared\Domain\Exception\AccessDeniedDomainException
     */
    #[Route('/user/delete/{userId}', name: 'admin-user-soft-delete', methods: ['PATCH'])]
    public function softDelete(string $userId, SoftDeleteUserUseCase $useCase): JsonResponse
    {
        $currentUserId = $this->ensureCurrentUserId();

        if ($currentUserId === $userId) {
            throw new BadRequestDomainException('User cannot soft-delete self');
        }

        $useCaseRequest = new SoftDeleteUserRequest($userId);

        $response = $useCase->run($useCaseRequest);

        $data = $this->serializer->serialize([
            'user' => $response->user,
        ], 'json', ['groups' => ['user']]);

        return $this->jsonResponse($data);
    }

    /**
     * @param string $userId
     * @param ForceDeleteUserUseCase $useCase
     * @return JsonResponse
     * @throws BadRequestDomainException
     * @throws \App\Modules\Shared\Domain\Exception\AccessDeniedDomainException
     */
    #[Route('/user/delete/{userId}', name: 'admin-user-force-delete', methods: ['DELETE'])]
    public function forceDelete(string $userId, ForceDeleteUserUseCase $useCase): JsonResponse
    {
        $currentUserId = $this->ensureCurrentUserId();

        if ($currentUserId === $userId) {
            throw new BadRequestDomainException('User cannot soft-delete self');
        }

        $useCaseRequest = new ForceDeleteUserRequest($userId);

        $response = $useCase->run($useCaseRequest);

        return $this->json($response);
    }
}
