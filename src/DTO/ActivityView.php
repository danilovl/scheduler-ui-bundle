<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\DTO;

final readonly class ActivityView
{
    /**
     * @param list<RunRecord> $runs
     * @param list<UpcomingRun> $upcoming
     */
    public function __construct(
        public string $generatedAt,
        public string $until,
        public int $hours,
        public array $runs,
        public array $upcoming,
        public bool $upcomingTruncated = false
    ) {}
}
