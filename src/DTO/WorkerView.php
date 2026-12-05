<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\DTO;

use Danilovl\SchedulerUiBundle\Enum\WorkerState;

final readonly class WorkerView
{
    public function __construct(
        public WorkerState $state,
        public string $transport,
        public string $command,
        public ?string $startedAt = null,
        public ?string $lastSeenAt = null,
        public ?int $pid = null
    ) {}
}
