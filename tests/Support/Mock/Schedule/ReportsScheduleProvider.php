<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Support\Mock\Schedule;

use Danilovl\SchedulerUiBundle\Tests\Support\Mock\Message\AsyncMessage;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\{
    RecurringMessage,
    Schedule,
    ScheduleProviderInterface
};

#[AsSchedule(self::NAME)]
final class ReportsScheduleProvider implements ScheduleProviderInterface
{
    public const string NAME = 'reports';

    public function getSchedule(): Schedule
    {
        $asyncMessage = new AsyncMessage;
        $recurringMessage = RecurringMessage::every(30, $asyncMessage);

        return new Schedule()->add($recurringMessage);
    }
}
