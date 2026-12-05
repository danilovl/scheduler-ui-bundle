<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Action\Api;

use Danilovl\SchedulerUiBundle\Service\ScheduleOverviewProvider;
use Symfony\Component\HttpFoundation\{
    JsonResponse,
    Request
};

readonly class GetActivityAction
{
    private const int DEFAULT_HOURS = 24;

    private const int MAX_HOURS = 168;

    private const int DEFAULT_RUNS_LIMIT = 100;

    private const int MAX_RUNS_LIMIT = 500;

    public function __construct(private ScheduleOverviewProvider $scheduleOverviewProvider) {}

    public function __invoke(Request $request): JsonResponse
    {
        $hours = $request->query->getInt('hours', self::DEFAULT_HOURS);
        $hours = max(1, min(self::MAX_HOURS, $hours));

        $runsLimit = $request->query->getInt('limit', self::DEFAULT_RUNS_LIMIT);
        $runsLimit = max(1, min(self::MAX_RUNS_LIMIT, $runsLimit));

        $activityView = $this->scheduleOverviewProvider->getActivity($hours, $runsLimit);

        return new JsonResponse($activityView);
    }
}
