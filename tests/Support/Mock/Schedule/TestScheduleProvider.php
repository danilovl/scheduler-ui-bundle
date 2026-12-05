<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Support\Mock\Schedule;

use Danilovl\SchedulerUiBundle\Tests\Support\Mock\Message\{
    CleanupMessage,
    FailingMessage,
    ReportMessage
};
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\{
    RecurringMessage,
    Schedule,
    ScheduleProviderInterface
};

#[AsSchedule(self::NAME)]
final class TestScheduleProvider implements ScheduleProviderInterface
{
    public const string NAME = 'test';

    public function getSchedule(): Schedule
    {
        $reportMessage = new ReportMessage('daily', 3);
        $cleanupMessage = new CleanupMessage;
        $failingMessage = new FailingMessage;
        $state = new ArrayAdapter;

        $report = RecurringMessage::every('5 minutes', $reportMessage, '2026-01-01 00:00:00');
        $cleanup = RecurringMessage::cron('0 3 * * *', $cleanupMessage);
        $failing = RecurringMessage::every('1 hour', $failingMessage)->withJitter(30);

        return new Schedule()
            ->add($report, $cleanup, $failing)
            ->stateful($state)
            ->processOnlyLastMissedRun(true);
    }
}
