<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Support\Mock\Message;

final readonly class AsyncMessage
{
    public function __construct(public string $payload = 'sync-feed') {}
}
