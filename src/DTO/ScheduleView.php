<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\DTO;

final readonly class ScheduleView
{
    /**
     * @param list<TaskView> $tasks
     */
    public function __construct(
        public string $name,
        public string $transport,
        public WorkerView $worker,
        public ?string $providerClass = null,
        public bool $stateful = false,
        public ?string $lock = null,
        public bool $processOnlyLastMissedRun = false,
        public array $tasks = [],
        public ?string $error = null
    ) {}
}
