<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Action\Api;

use Danilovl\SchedulerUiBundle\Service\ScheduleOverviewProvider;
use Symfony\Component\HttpFoundation\JsonResponse;

readonly class GetSchedulesAction
{
    public function __construct(private ScheduleOverviewProvider $scheduleOverviewProvider) {}

    public function __invoke(): JsonResponse
    {
        $overview = $this->scheduleOverviewProvider->getOverview();

        return new JsonResponse($overview);
    }
}
