<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Action\Api;

use Danilovl\SchedulerUiBundle\Service\{
    CsrfTokenChecker,
    RunHistoryStorage,
    RunInterrupter,
    ScheduleRegistry
};
use Symfony\Component\HttpFoundation\{
    JsonResponse,
    Request,
    Response
};

readonly class InterruptRunAction
{
    public function __construct(
        private ScheduleRegistry $scheduleRegistry,
        private RunHistoryStorage $runHistoryStorage,
        private RunInterrupter $runInterrupter,
        private CsrfTokenChecker $csrfTokenChecker
    ) {}

    public function __invoke(
        Request $request,
        string $scheduleName,
        string $taskId,
        string $runId
    ): JsonResponse {
        $isValidToken = $this->csrfTokenChecker->isValid($request);
        if (!$isValidToken) {
            return new JsonResponse(
                data: ['message' => 'invalidCsrfToken'],
                status: Response::HTTP_FORBIDDEN
            );
        }

        $hasSchedule = $this->scheduleRegistry->has($scheduleName);
        if (!$hasSchedule) {
            return new JsonResponse(
                data: ['message' => 'scheduleNotFound'],
                status: Response::HTTP_NOT_FOUND
            );
        }

        $record = $this->runHistoryStorage->find($scheduleName, $taskId, $runId);
        if ($record === null) {
            return new JsonResponse(
                data: ['message' => 'runNotFound'],
                status: Response::HTTP_NOT_FOUND
            );
        }

        $isActive = $record->status->isActive();
        if (!$isActive) {
            return new JsonResponse(
                data: ['message' => 'runAlreadyFinished'],
                status: Response::HTTP_CONFLICT
            );
        }

        $interrupted = $this->runInterrupter->interruptManually($record);

        return new JsonResponse($interrupted);
    }
}
