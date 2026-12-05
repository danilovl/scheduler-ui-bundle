<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Support\Mock\Message;

final readonly class FailingMessage
{
    public function __construct(public string $reason = 'Mail server is down') {}
}
