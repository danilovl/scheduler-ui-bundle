<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\DTO;

use Danilovl\SchedulerUiBundle\Enum\TaskState;

final readonly class TaskView
{
    /**
     * @param list<MessageView> $messages
     * @param list<string> $nextRuns
     */
    public function __construct(
        public string $id,
        public string $scheduleName,
        public string $title,
        public string $provider,
        public TriggerView $trigger,
        public TaskState $state,
        public array $messages = [],
        public ?string $nextRunAt = null,
        public array $nextRuns = [],
        public ?string $expectedRunAt = null,
        public bool $overdue = false,
        public ?RunRecord $lastRun = null,
        public ?string $error = null,
        public bool $paused = false,
        public ?string $pausedAt = null,
        public TaskStats $stats = new TaskStats,
        public bool $stalled = false
    ) {}
}
