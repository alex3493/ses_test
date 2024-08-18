<?php
declare(strict_types=1);

namespace App\Tests\Seeder;

use App\Modules\Shared\Domain\ValueObject\EntityId;
use App\Modules\User\Domain\User;
use App\Modules\WorkEntity\Domain\WorkEntity;
use App\Modules\WorkEntity\Domain\WorkEntityActionEnum;
use App\Modules\WorkEntity\Domain\WorkEntityHistoryLog;

class WorkEntitySeeder extends SeederBase
{
    public function seedWorkEntities(User $user, array $options = []): array
    {
        $options = array_merge([
            'count' => 10,
            'endDate' => true,
        ], $options);

        $now = new \DateTime();

        $repository = $this->objectManager->getRepository(WorkEntity::class);

        // Just in case we call this seeder more than once during the same test,
        // we must be sure that we use work entity dates that precede existing records.
        // This is for test only: keep in mind that sorting by id (uuid v7) will not work
        // in tests, and we should rely on startDate or createdAt.
        $existingWorkEntities = $repository->findAll();
        $oldestWorkEntity = array_shift($existingWorkEntities);

        if (! is_null($oldestWorkEntity)) {
            $now = $oldestWorkEntity->getStartDate();
        }

        $workEntities = [];

        for ($i = $options['count'] + 1; $i > 1; --$i) {
            $start = (clone($now))->sub(new \DateInterval('P'.$i.'D'))->setTime(8, 0, 0);
            $end = (clone($start))->add(new \DateInterval('PT8H'));

            $workEntity = new WorkEntity(EntityId::create(), $user, $start, $end, $start);
            $workEntities[] = $workEntity;
        }

        if (! $options['endDate']) {
            // Leave latest work entity open (no end date).
            $workEntities[$options['count'] - 1]->setEndDate(null);
        }

        // We need access to work entity history.
        $workEntityHistoryRepository = $this->objectManager->getRepository(WorkEntityHistoryLog::class);

        foreach ($workEntities as $workEntity) {
            $repository->save($workEntity);

            // Create work entity history log records.
            // Each record should have "open" action and createdAt set from work entity startDate.
            $historyEntry = new WorkEntityHistoryLog(EntityId::create(), $workEntity, WorkEntityActionEnum::OPEN,
                $workEntity, $workEntity->getStartDate());
            $workEntityHistoryRepository->save($historyEntry);

            if (! $workEntity->isOpen()) {
                // Closed records should refer to the same work entity and have createdAt set from work entity endDate.
                $historyEntry = new WorkEntityHistoryLog(EntityId::create(), $workEntity, WorkEntityActionEnum::CLOSE,
                    $workEntity, $workEntity->getEndDate());
                $workEntityHistoryRepository->save($historyEntry);
            }
        }

        return $workEntities;
    }
}
