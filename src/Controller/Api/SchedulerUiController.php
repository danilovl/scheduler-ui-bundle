<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Controller\Api;

use Danilovl\SchedulerUiBundle\Action\Api\{
    ClearHistoryAction,
    DeleteRunAction,
    GetActivityAction,
    GetConfigAction,
    GetHistoryAction,
    GetSchedulesAction,
    InterruptRunAction,
    PauseTaskAction,
    RunTaskAction
};
use Symfony\Component\HttpFoundation\{
    JsonResponse,
    Request
};
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
final readonly class SchedulerUiController
{
    private const string SCHEDULE_REQUIREMENT = '[^/]+';

    private const string TASK_REQUIREMENT = '[^/]+';

    private const string RUN_REQUIREMENT = '[^/]+';

    public function __construct(
        private GetConfigAction $getConfigAction,
        private GetSchedulesAction $getSchedulesAction,
        private GetHistoryAction $getHistoryAction,
        private RunTaskAction $runTaskAction,
        private ClearHistoryAction $clearHistoryAction,
        private PauseTaskAction $pauseTaskAction,
        private GetActivityAction $getActivityAction,
        private InterruptRunAction $interruptRunAction,
        private DeleteRunAction $deleteRunAction
    ) {}

    #[Route(
        path: '/config',
        name: 'danilovl_scheduler_ui_api_config',
        methods: [Request::METHOD_GET]
    )]
    public function config(): JsonResponse
    {
        return $this->getConfigAction->__invoke();
    }

    #[Route(
        path: '/schedules',
        name: 'danilovl_scheduler_ui_api_schedules',
        methods: [Request::METHOD_GET]
    )]
    public function schedules(): JsonResponse
    {
        return $this->getSchedulesAction->__invoke();
    }

    #[Route(
        path: '/schedules/{schedule}/tasks/{task}/history',
        name: 'danilovl_scheduler_ui_api_history',
        requirements: ['schedule' => self::SCHEDULE_REQUIREMENT, 'task' => self::TASK_REQUIREMENT],
        methods: [Request::METHOD_GET]
    )]
    public function history(string $schedule, string $task): JsonResponse
    {
        return $this->getHistoryAction->__invoke($schedule, $task);
    }

    #[Route(
        path: '/schedules/{schedule}/tasks/{task}/history',
        name: 'danilovl_scheduler_ui_api_history_clear',
        requirements: ['schedule' => self::SCHEDULE_REQUIREMENT, 'task' => self::TASK_REQUIREMENT],
        methods: [Request::METHOD_DELETE]
    )]
    public function clearHistory(
        Request $request,
        string $schedule,
        string $task
    ): JsonResponse {
        return $this->clearHistoryAction->__invoke($request, $schedule, $task);
    }

    #[Route(
        path: '/schedules/{schedule}/tasks/{task}/history/{run}/interrupt',
        name: 'danilovl_scheduler_ui_api_run_interrupt',
        requirements: [
            'schedule' => self::SCHEDULE_REQUIREMENT,
            'task' => self::TASK_REQUIREMENT,
            'run' => self::RUN_REQUIREMENT
        ],
        methods: [Request::METHOD_POST]
    )]
    public function interruptRun(
        Request $request,
        string $schedule,
        string $task,
        string $run
    ): JsonResponse {
        return $this->interruptRunAction->__invoke($request, $schedule, $task, $run);
    }

    #[Route(
        path: '/schedules/{schedule}/tasks/{task}/history/{run}',
        name: 'danilovl_scheduler_ui_api_run_delete',
        requirements: [
            'schedule' => self::SCHEDULE_REQUIREMENT,
            'task' => self::TASK_REQUIREMENT,
            'run' => self::RUN_REQUIREMENT
        ],
        methods: [Request::METHOD_DELETE]
    )]
    public function deleteRun(
        Request $request,
        string $schedule,
        string $task,
        string $run
    ): JsonResponse {
        return $this->deleteRunAction->__invoke($request, $schedule, $task, $run);
    }

    #[Route(
        path: '/schedules/{schedule}/tasks/{task}/run',
        name: 'danilovl_scheduler_ui_api_run',
        requirements: ['schedule' => self::SCHEDULE_REQUIREMENT, 'task' => self::TASK_REQUIREMENT],
        methods: [Request::METHOD_POST]
    )]
    public function run(
        Request $request,
        string $schedule,
        string $task
    ): JsonResponse {
        return $this->runTaskAction->__invoke($request, $schedule, $task);
    }

    #[Route(
        path: '/schedules/{schedule}/tasks/{task}/pause',
        name: 'danilovl_scheduler_ui_api_pause',
        requirements: ['schedule' => self::SCHEDULE_REQUIREMENT, 'task' => self::TASK_REQUIREMENT],
        methods: [Request::METHOD_POST]
    )]
    public function pause(
        Request $request,
        string $schedule,
        string $task
    ): JsonResponse {
        return $this->pauseTaskAction->__invoke($request, $schedule, $task, true);
    }

    #[Route(
        path: '/schedules/{schedule}/tasks/{task}/pause',
        name: 'danilovl_scheduler_ui_api_resume',
        requirements: ['schedule' => self::SCHEDULE_REQUIREMENT, 'task' => self::TASK_REQUIREMENT],
        methods: [Request::METHOD_DELETE]
    )]
    public function resume(
        Request $request,
        string $schedule,
        string $task
    ): JsonResponse {
        return $this->pauseTaskAction->__invoke($request, $schedule, $task, false);
    }

    #[Route(
        path: '/activity',
        name: 'danilovl_scheduler_ui_api_activity',
        methods: [Request::METHOD_GET]
    )]
    public function activity(Request $request): JsonResponse
    {
        return $this->getActivityAction->__invoke($request);
    }
}
