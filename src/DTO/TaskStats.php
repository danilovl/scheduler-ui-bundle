<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\DTO;

final readonly class TaskStats
{
    /**
     * @param list<string> $recentStatuses
     */
    public function __construct(
        public int $total = 0,
        public int $success = 0,
        public int $failed = 0,
        public int $skipped = 0,
        public ?float $successRate = null,
        public ?float $averageDurationMs = null,
        public ?float $maxDurationMs = null,
        public array $recentStatuses = [],
        public ?RunRecord $lastFailure = null
    ) {}
}
