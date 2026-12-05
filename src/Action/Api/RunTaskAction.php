<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Action\Api;

use Danilovl\SchedulerUiBundle\DTO\{
    RunRecord,
    RunResultView
};
use Danilovl\SchedulerUiBundle\Enum\RunStatus;
use Danilovl\SchedulerUiBundle\Exception\TaskNotFoundException;
use Danilovl\SchedulerUiBundle\Service\{
    ConfigurationProvider,
    CsrfTokenChecker,
    ManualRunner
};
use Symfony\Component\HttpFoundation\{
    JsonResponse,
    Request,
    Response
};

readonly class RunTaskAction
{
    public function __construct(
        private ManualRunner $manualRunner,
        private ConfigurationProvider $configurationProvider,
        private CsrfTokenChecker $csrfTokenChecker
    ) {}

    public function __invoke(
        Request $request,
        string $scheduleName,
        string $taskId
    ): JsonResponse {
        if (!$this->configurationProvider->allowManualRun) {
            return new JsonResponse(
                data: ['message' => 'manualRunDisabled'],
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

        try {
            $records = $this->manualRunner->run($scheduleName, $taskId);
        } catch (TaskNotFoundException) {
            return new JsonResponse(
                data: ['message' => 'taskNotFound'],
                status: Response::HTTP_NOT_FOUND
            );
        }

        $hasFailure = array_any($records, static fn (RunRecord $record): bool => $record->status === RunStatus::Failed);
        $runResultView = new RunResultView(!$hasFailure, $records);

        return new JsonResponse($runResultView);
    }
}
