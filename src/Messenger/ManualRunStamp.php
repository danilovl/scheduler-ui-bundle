<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Messenger;

use Symfony\Component\Messenger\Stamp\StampInterface;

final readonly class ManualRunStamp implements StampInterface
{
    public function __construct(
        public string $runId,
        public string $scheduleName,
        public string $taskId
    ) {}
}
