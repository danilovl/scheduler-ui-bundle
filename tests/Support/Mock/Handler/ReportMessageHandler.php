<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Support\Mock\Handler;

use Danilovl\SchedulerUiBundle\Tests\Support\Mock\Message\{
    AsyncMessage,
    CleanupMessage,
    ReportMessage
};
use Danilovl\SchedulerUiBundle\Tests\Support\Mock\Service\HandledMessageCollector;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

final readonly class ReportMessageHandler
{
    public function __construct(private HandledMessageCollector $collector) {}

    #[AsMessageHandler]
    public function report(ReportMessage $message): void
    {
        $this->collector->add($message);
    }

    #[AsMessageHandler]
    public function cleanup(CleanupMessage $message): void
    {
        $this->collector->add($message);
    }

    #[AsMessageHandler]
    public function async(AsyncMessage $message): void
    {
        $this->collector->add($message);
    }
}
