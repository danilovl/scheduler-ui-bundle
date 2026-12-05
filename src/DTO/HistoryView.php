<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\DTO;

final readonly class HistoryView
{
    /**
     * @param list<RunRecord> $items
     */
    public function __construct(
        public string $scheduleName,
        public string $taskId,
        public array $items
    ) {}
}
