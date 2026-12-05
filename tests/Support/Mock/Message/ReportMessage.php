<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Support\Mock\Message;

final readonly class ReportMessage
{
    public function __construct(
        public string $name,
        public int $days
    ) {}
}
