<?php
declare(strict_types=1);

namespace App\EntryPoint\Http\Controller;

use App\EntryPoint\Http\Contract\AbstractApiController;
use App\Modules\Shared\Application\MessageResponse;
use App\Modules\Shared\Domain\Bus\Command\CommandBus;
use App\Modules\Shared\Domain\Bus\Query\QueryBus;
use App\Modules\Shared\Domain\Exception\AccessDeniedDomainException;
use App\Modules\WorkEntity\Application\Admin\ForceDeleteWorkEntity\ForceDeleteWorkEntityCommand;
use App\Modules\WorkEntity\Application\Admin\SoftDeleteWorkEntity\SoftDeleteWorkEntityCommand;
use App\Modules\WorkEntity\Application\Admin\SoftDeleteWorkEntity\SoftDeleteWorkEntityResponse;
use App\Modules\WorkEntity\Application\CreateOrUpdateWorkEntity\CreateOrUpdateWorkEntityCommand;
use App\Modules\WorkEntity\Application\CreateOrUpdateWorkEntity\CreateOrUpdateWorkEntityResponse;
use App\Modules\WorkEntity\Application\WorkEntityList\WorkEntityListQuery;
use App\Modules\WorkEntity\Application\WorkEntityList\WorkEntityListResponse;
use App\Modules\WorkEntity\Domain\WorkEntityActionEnum;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
class WorkEntityController extends AbstractApiController
{
    /**
     * @param Request $request
     * @param QueryBus $queryBus
     * @return JsonResponse
     * @throws AccessDeniedDomainException
     */
    #[Route('/web/work-entities', name: 'work-entity-list-web', methods: ['GET'])]
    #[Route('/app/work-entities', name: 'work-entity-list-app', methods: ['GET'])]
    public function index(Request $request, QueryBus $queryBus): JsonResponse
    {
        $userId = $this->ensureCurrentUserId();

        $query = new WorkEntityListQuery($userId, $request->query->getInt('page', 1),
            $request->query->getInt('limit', 15), $request->query->getString('orderBy', 'startDate'),
            $request->query->getString('orderType', 'DESC'), $request->query->getBoolean('withDeleted', false));

        /** @var WorkEntityListResponse $response */
        $response = $queryBus->ask($query);

        $data = $this->serializer->serialize([
            'items' => $response->items,
            'totalPages' => $response->totalPages,
            'totalItems' => $response->totalItems,
        ], 'json', ['groups' => ['work-entity']]);

        return $this->jsonResponse($data);
    }

    /**
     * @param CommandBus $commandBus
     * @return JsonResponse
     * @throws AccessDeniedDomainException
     */
    #[Route('/web/work-entity/open', name: 'work-entity-open-web', methods: ['POST'])]
    #[Route('/app/work-entity/open', name: 'work-entity-open-app', methods: ['POST'])]
    public function open(CommandBus $commandBus): JsonResponse
    {
        return $this->workEntityAction(WorkEntityActionEnum::OPEN, $commandBus);
    }

    /**
     * @param CommandBus $commandBus
     * @return JsonResponse
     * @throws AccessDeniedDomainException
     */
    #[Route('/web/work-entity/close', name: 'work-entity-close-web', methods: ['PATCH'])]
    #[Route('/app/work-entity/close', name: 'work-entity-close-app', methods: ['PATCH'])]
    public function close(CommandBus $commandBus): JsonResponse
    {
        return $this->workEntityAction(WorkEntityActionEnum::CLOSE, $commandBus);
    }

    #[Route('/admin/work-entity/delete/{workEntityId}', name: 'work-entity-soft-delete', methods: ['PATCH'])]
    public function delete(CommandBus $commandBus, string $workEntityId): JsonResponse
    {
        $command = new SoftDeleteWorkEntityCommand($workEntityId);

        /** @var SoftDeleteWorkEntityResponse $response */
        $response = $commandBus->dispatch($command);

        $data = $this->serializer->serialize([
            'workEntity' => $response->workEntity,
        ], 'json', ['groups' => ['work-entity']]);

        return $this->jsonResponse($data);
    }

    #[Route('/admin/work-entity/delete/{workEntityId}', name: 'work-entity-force-delete', methods: ['DELETE'])]
    public function forceDelete(CommandBus $commandBus, string $workEntityId): JsonResponse
    {
        $command = new ForceDeleteWorkEntityCommand($workEntityId);

        /** @var MessageResponse $response */
        $response = $commandBus->dispatch($command);

        return $this->json($response);
    }

    /**
     * @param WorkEntityActionEnum $action
     * @param CommandBus $commandBus
     * @return JsonResponse
     * @throws AccessDeniedDomainException
     */
    private function workEntityAction(WorkEntityActionEnum $action, CommandBus $commandBus): JsonResponse
    {
        $userId = $this->ensureCurrentUserId();

        $command = new CreateOrUpdateWorkEntityCommand($userId, $action);

        /** @var CreateOrUpdateWorkEntityResponse $response */
        $response = $commandBus->dispatch($command);

        $data = $this->serializer->serialize([
            'workEntity' => $response->workEntity,
        ], 'json', ['groups' => ['work-entity']]);

        return $this->jsonResponse($data);
    }
}
