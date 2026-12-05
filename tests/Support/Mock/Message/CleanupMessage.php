<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Support\Mock\Message;

final readonly class CleanupMessage
{
    public function __construct(public bool $dryRun = false) {}
}
