<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Support\Mock\Handler;

use Danilovl\SchedulerUiBundle\Tests\Support\Mock\Message\FailingMessage;
use RuntimeException;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class FailingMessageHandler
{
    public function __invoke(FailingMessage $message): void
    {
        throw new RuntimeException($message->reason);
    }
}
