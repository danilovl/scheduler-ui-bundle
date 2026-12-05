<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Action\Api;

use Danilovl\SchedulerUiBundle\DTO\TaskPause;
use Danilovl\SchedulerUiBundle\Service\{
    ConfigurationProvider,
    CsrfTokenChecker,
    ScheduleRegistry,
    TaskPauseStorage
};
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\{
    JsonResponse,
    Request,
    Response
};

readonly class PauseTaskAction
{
    public function __construct(
        private ScheduleRegistry $scheduleRegistry,
        private TaskPauseStorage $taskPauseStorage,
        private ConfigurationProvider $configurationProvider,
        private CsrfTokenChecker $csrfTokenChecker,
        private ClockInterface $clock
    ) {}

    public function __invoke(
        Request $request,
        string $scheduleName,
        string $taskId,
        bool $paused
    ): JsonResponse {
        if (!$this->configurationProvider->allowPause) {
            return new JsonResponse(
                data: ['message' => 'pauseDisabled'],
                status: Response::HTTP_FORBIDDEN
            );
        }

        $isValidToken = $this->csrfTokenChecker->isValid($request);
        if (!$isValidToken) {
            return new JsonResponse(
                data: ['message' => 'invalidCsrfToken'],
                status: Response::HTTP_FORBIDDEN
            );
        }

        $recurringMessage = $this->scheduleRegistry->findRecurringMessage($scheduleName, $taskId);
        if ($recurringMessage === null) {
            return new JsonResponse(
                data: ['message' => 'taskNotFound'],
                status: Response::HTTP_NOT_FOUND
            );
        }

        if (!$paused) {
            $this->taskPauseStorage->remove($scheduleName, $taskId);

            return new JsonResponse(status: Response::HTTP_NO_CONTENT);
        }

        $pause = $this->taskPauseStorage->get($scheduleName, $taskId);
        if ($pause === null) {
            $now = $this->clock->now();
            $pause = new TaskPause(scheduleName: $scheduleName, taskId: $taskId, pausedAt: $now);
            $this->taskPauseStorage->save($pause);
        }

        return new JsonResponse($pause->toArray());
    }
}
