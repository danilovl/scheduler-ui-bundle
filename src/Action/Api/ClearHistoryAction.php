<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Action\Api;

use Danilovl\SchedulerUiBundle\Service\{
    CsrfTokenChecker,
    RunHistoryStorage,
    ScheduleRegistry
};
use Symfony\Component\HttpFoundation\{
    JsonResponse,
    Request,
    Response
};

readonly class ClearHistoryAction
{
    public function __construct(
        private ScheduleRegistry $scheduleRegistry,
        private RunHistoryStorage $runHistoryStorage,
        private CsrfTokenChecker $csrfTokenChecker
    ) {}

    public function __invoke(
        Request $request,
        string $scheduleName,
        string $taskId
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

        $this->runHistoryStorage->clear($scheduleName, $taskId);

        return new JsonResponse(status: Response::HTTP_NO_CONTENT);
    }
}
