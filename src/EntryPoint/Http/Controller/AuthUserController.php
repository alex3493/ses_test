<?php
declare(strict_types=1);

namespace App\EntryPoint\Http\Controller;

use App\EntryPoint\Http\Contract\AbstractApiController;
use App\Modules\User\Application\AuthUser\ChangePassword\ChangePasswordRequest;
use App\Modules\User\Application\AuthUser\ChangePassword\ChangePasswordUseCase;
use App\Modules\User\Application\AuthUser\DeleteAuthUser\DeleteAuthUserRequest;
use App\Modules\User\Application\AuthUser\DeleteAuthUser\DeleteAuthUserUseCase;
use App\Modules\User\Application\AuthUser\LoginAuthUser\LoginAuthUserRequest;
use App\Modules\User\Application\AuthUser\LoginAuthUser\LoginAuthUserUseCase;
use App\Modules\User\Application\AuthUser\LogoutAuthUser\LogoutAuthUserRequest;
use App\Modules\User\Application\AuthUser\LogoutAuthUser\LogoutAuthUserUseCase;
use App\Modules\User\Application\AuthUser\LogoutWebUser\LogoutWebUserRequest;
use App\Modules\User\Application\AuthUser\LogoutWebUser\LogoutWebUserUseCase;
use App\Modules\User\Application\AuthUser\RegisterAuthUser\RegisterAuthUserRequest;
use App\Modules\User\Application\AuthUser\RegisterAuthUser\RegisterAuthUserUseCase;
use App\Modules\User\Application\AuthUser\SignOutAuthUser\SignOutAuthUserRequest;
use App\Modules\User\Application\AuthUser\SignOutAuthUser\SignOutAuthUserUseCase;
use App\Modules\User\Application\AuthUser\UpdateUser\UpdateUserRequest;
use App\Modules\User\Application\AuthUser\UpdateUser\UpdateUserUseCase;
use App\Modules\User\Application\Common\CreateUser\CreateUserRequest;
use App\Modules\User\Application\Common\CreateUser\CreateUserUseCase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
class AuthUserController extends AbstractApiController
{
    /**
     * @param Request $request
     * @param RegisterAuthUserUseCase $useCase
     * @return JsonResponse
     * @throws \App\Modules\Shared\Domain\Exception\BadRequestDomainException
     * @throws \App\Modules\Shared\Domain\Exception\ValidationException
     */
    #[Route('/app/register', name: 'app-register', methods: ['POST'])]
    public function register(Request $request, RegisterAuthUserUseCase $useCase): JsonResponse
    {
        $jsonData = $this->getRequestData($request, [
            'email',
            'password',
            ['passwordConfirmation', 'password_confirmation'],
            'name',
            ['deviceName', 'device_name'],
        ], [
            'email',
            'password',
            'passwordConfirmation',
        ]);

        $useCaseRequest = new RegisterAuthUserRequest($this->validator, $jsonData['email'], $jsonData['password'],
            $jsonData['passwordConfirmation'], $jsonData['name'], $jsonData['deviceName']);

        $useCaseRequest->validate('User');

        $response = $useCase->run($useCaseRequest);

        $data = $this->serializer->serialize([
            'user' => $response->user,
            'token' => $response->token,
        ], 'json', ['groups' => ['user', 'user-tokens']]);

        return $this->jsonResponse($data);
    }

    /**
     * @param Request $request
     * @param \App\Modules\User\Application\Common\CreateUser\CreateUserUseCase $useCase
     * @return JsonResponse
     * @throws \App\Modules\Shared\Domain\Exception\BadRequestDomainException
     * @throws \App\Modules\Shared\Domain\Exception\ValidationException
     */
    #[Route('/web/register', name: 'web-register', methods: ['POST'])]
    public function create(Request $request, CreateUserUseCase $useCase): JsonResponse
    {
        $jsonData = $this->getRequestData($request, [
            'email',
            'password',
            ['passwordConfirmation', 'password_confirmation'],
            'name',
        ], [
            'email',
            'password',
            'passwordConfirmation',
        ]);

        $useCaseRequest = new CreateUserRequest($this->validator, $jsonData['email'], $jsonData['password'],
            $jsonData['passwordConfirmation'], $jsonData['name']);

        $useCaseRequest->validate('User');

        $response = $useCase->run($useCaseRequest);

        $data = $this->serializer->serialize([
            'user' => $response->user,
        ], 'json', ['groups' => ['user']]);

        return $this->jsonResponse($data);
    }

    /**
     * @param Request $request
     * @param LoginAuthUserUseCase $useCase
     * @return JsonResponse
     * @throws \App\Modules\Shared\Domain\Exception\BadRequestDomainException
     */
    #[Route('/app/login', name: 'login', methods: ['POST'])]
    public function login(Request $request, LoginAuthUserUseCase $useCase): JsonResponse
    {
        $jsonData = $this->getRequestData($request, [
            'email',
            'password',
            ['deviceName', 'device_name'],
        ], [
            'email',
            'password',
        ]);
        $useCaseRequest = new LoginAuthUserRequest($jsonData['email'], $jsonData['password'], $jsonData['deviceName']);

        $response = $useCase->run($useCaseRequest);

        $data = $this->serializer->serialize([
            'user' => $response->user,
            'token' => $response->token,
        ], 'json', ['groups' => ['user', 'user-tokens']]);

        return $this->jsonResponse($data);
    }

    /**
     * @param string $tokenId
     * @param \App\Modules\User\Application\AuthUser\LogoutAuthUser\LogoutAuthUserUseCase $useCase
     * @return JsonResponse
     */
    #[Route('/app/account/logout/{tokenId}', name: 'app-logout', methods: ['DELETE'])]
    #[Route('/web/account/logout/{tokenId}', name: 'web-logout', methods: ['DELETE'])]
    public function logout(string $tokenId, LogoutAuthUserUseCase $useCase): JsonResponse
    {
        $useCaseRequest = new LogoutAuthUserRequest($tokenId);

        $response = $useCase->run($useCaseRequest);

        // Reserved: we can reinit auth tokens collection before normalizing. For now, we
        // do it in \App\Modules\User\Domain\User::getAuthTokens getter.
        //$authTokens = $response->user->getAuthTokens()->toArray();
        //$response->user->importAuthTokens($authTokens);

        $data = $this->serializer->serialize([
            'user' => $response->user,
        ], 'json', ['groups' => ['user', 'user-tokens']]);

        return $this->jsonResponse($data);
    }

    /**
     * @param \App\Modules\User\Application\AuthUser\SignOutAuthUser\SignOutAuthUserUseCase $useCase
     * @return JsonResponse
     * @throws \App\Modules\Shared\Domain\Exception\AccessDeniedDomainException
     */
    #[Route('/app/account/me/sign-out', name: 'me.app-sign-out', methods: ['POST'])]
    #[Route('/web/account/me/sign-out', name: 'me.web-sign-out', methods: ['POST'])]
    public function signOut(SignOutAuthUserUseCase $useCase): JsonResponse
    {
        $userId = $this->ensureCurrentUserId();

        $useCaseRequest = new SignOutAuthUserRequest($userId);

        /** @var \App\Modules\User\Application\AuthUser\SignOutAuthUser\SignOutAuthUserResponse $response */
        $response = $useCase->run($useCaseRequest);

        $data = $this->serializer->serialize([
            'user' => $response->user,
        ], 'json', ['groups' => ['user', 'user-tokens']]);

        return $this->jsonResponse($data);
    }

    /**
     * @param \App\Modules\User\Application\AuthUser\LogoutWebUser\LogoutWebUserUseCase $useCase
     * @return JsonResponse
     * @throws \App\Modules\Shared\Domain\Exception\AccessDeniedDomainException
     */
    #[Route('/web/account/me/logout', name: 'me.web-logout', methods: ['POST'])]
    public function webLogout(LogoutWebUserUseCase $useCase): JsonResponse
    {
        $userId = $this->ensureCurrentUserId();

        $useCaseRequest = new LogoutWebUserRequest($userId);

        $response = $useCase->run($useCaseRequest);

        $data = $this->serializer->serialize($response, 'json');

        return $this->jsonResponse($data);
    }

    /**
     * @param Request $request
     * @param \App\Modules\User\Application\AuthUser\UpdateUser\UpdateUserUseCase $useCase
     * @return JsonResponse
     * @throws \App\Modules\Shared\Domain\Exception\AccessDeniedDomainException
     * @throws \App\Modules\Shared\Domain\Exception\BadRequestDomainException
     */
    #[Route('/app/account/me/update', name: 'me.app-update', methods: ['PATCH'])]
    #[Route('/web/account/me/update', name: 'me.web-update', methods: ['PATCH'])]
    public function update(Request $request, UpdateUserUseCase $useCase): JsonResponse
    {
        $userId = $this->ensureCurrentUserId();

        $jsonData = $this->getRequestData($request, [
            'name',
        ]);

        $useCaseRequest = new UpdateUserRequest($userId, $jsonData['name']);

        $response = $useCase->run($useCaseRequest);

        $data = $this->serializer->serialize([
            'user' => $response->user,
        ], 'json', ['groups' => ['user']]);

        return $this->jsonResponse($data);
    }

    /**
     * @param Request $request
     * @param ChangePasswordUseCase $useCase
     * @return JsonResponse
     * @throws \App\Modules\Shared\Domain\Exception\AccessDeniedDomainException
     * @throws \App\Modules\Shared\Domain\Exception\BadRequestDomainException
     * @throws \App\Modules\Shared\Domain\Exception\ValidationException
     */
    #[Route('/app/account/me/change-password', name: 'me.app-change-password', methods: ['PATCH'])]
    #[Route('/web/account/me/change-password', name: 'me.web-change-password', methods: ['PATCH'])]
    public function changePassword(Request $request, ChangePasswordUseCase $useCase): JsonResponse
    {
        $userId = $this->ensureCurrentUserId();

        $jsonData = $this->getRequestData($request, [
            ['currentPassword', 'current_password'],
            'password',
            ['passwordConfirmation', 'password_confirmation'],
        ], [
            'currentPassword',
            'password',
            'passwordConfirmation',
        ]);

        $useCaseRequest = new ChangePasswordRequest($this->validator, $userId, $jsonData['currentPassword'],
            $jsonData['password'], $jsonData['passwordConfirmation']);

        $useCaseRequest->validate('User');

        $response = $useCase->run($useCaseRequest);

        $data = $this->serializer->serialize([
            'user' => $response->user,
        ], 'json', ['groups' => ['user']]);

        return $this->jsonResponse($data);
    }

    /**
     * @param Request $request
     * @param \App\Modules\User\Application\AuthUser\DeleteAuthUser\DeleteAuthUserUseCase $useCase
     * @return JsonResponse
     * @throws \App\Modules\Shared\Domain\Exception\AccessDeniedDomainException
     * @throws \App\Modules\Shared\Domain\Exception\BadRequestDomainException
     */
    #[Route('/app/account/me/delete-account', name: 'me.app-delete-account', methods: ['POST'])]
    #[Route('/web/account/me/delete-account', name: 'me.web-delete-account', methods: ['POST'])]
    public function deleteAccount(Request $request, DeleteAuthUserUseCase $useCase): JsonResponse
    {
        $userId = $this->ensureCurrentUserId();

        $jsonData = $this->getRequestData($request, [
            'password',
        ], [
            'password',
        ]);

        $useCaseRequest = new DeleteAuthUserRequest($userId, $jsonData['password']);

        $response = $useCase->run($useCaseRequest);

        $data = $this->serializer->serialize($response, 'json');

        return $this->jsonResponse($data);
    }
}
