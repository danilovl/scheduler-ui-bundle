<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\DTO;

final readonly class ScheduleOverview
{
    /**
     * @param list<ScheduleView> $schedules
     */
    public function __construct(
        public string $generatedAt,
        public array $schedules
    ) {}
}
