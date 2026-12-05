<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Support\Mock\Schedule;

use Danilovl\SchedulerUiBundle\Tests\Support\Mock\Service\HandledMessageCollector;
use Symfony\Component\Scheduler\Attribute\AsPeriodicTask;

#[AsPeriodicTask(frequency: 60)]
final readonly class HeartbeatTask
{
    public function __construct(private HandledMessageCollector $collector) {}

    public function __invoke(): void
    {
        $this->collector->add($this);
    }
}
