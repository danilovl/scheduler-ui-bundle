<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Action\Api;

use Danilovl\SchedulerUiBundle\DTO\HistoryView;
use Danilovl\SchedulerUiBundle\Service\{
    RunHistoryStorage,
    ScheduleRegistry
};
use Symfony\Component\HttpFoundation\{
    JsonResponse,
    Response
};

readonly class GetHistoryAction
{
    public function __construct(
        private ScheduleRegistry $scheduleRegistry,
        private RunHistoryStorage $runHistoryStorage
    ) {}

    public function __invoke(string $scheduleName, string $taskId): JsonResponse
    {
        $hasSchedule = $this->scheduleRegistry->has($scheduleName);
        if (!$hasSchedule) {
            return new JsonResponse(
                data: ['message' => 'scheduleNotFound'],
                status: Response::HTTP_NOT_FOUND
            );
        }

        $items = $this->runHistoryStorage->list($scheduleName, $taskId);
        $historyView = new HistoryView($scheduleName, $taskId, $items);

        return new JsonResponse($historyView);
    }
}
