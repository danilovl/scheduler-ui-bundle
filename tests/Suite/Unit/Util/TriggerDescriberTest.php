<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Suite\Unit\Util;

use Danilovl\SchedulerUiBundle\Enum\TriggerType;
use Danilovl\SchedulerUiBundle\Util\TriggerDescriber;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Scheduler\Trigger\{
    CallbackTrigger,
    CronExpressionTrigger,
    ExcludeTimeTrigger,
    JitterTrigger,
    PeriodicalTrigger
};

class TriggerDescriberTest extends TestCase
{
    public function testCronTrigger(): void
    {
        $trigger = CronExpressionTrigger::fromSpec('0 3 * * 1', null, 'Europe/Prague');

        $view = TriggerDescriber::describe($trigger);

        $this->assertSame(TriggerType::Cron, $view->type);
        $this->assertSame('0 3 * * 1', $view->expression);
        $this->assertSame('Europe/Prague', $view->timezone);
        $this->assertNull($view->intervalSeconds);
        $this->assertSame([], $view->decorators);
    }

    public function testPeriodicTrigger(): void
    {
        $trigger = new PeriodicalTrigger('10 minutes');

        $view = TriggerDescriber::describe($trigger);

        $this->assertSame(TriggerType::Periodic, $view->type);
        $this->assertSame(600.0, $view->intervalSeconds);
        $this->assertSame('every 10 minutes', $view->description);
    }

    public function testCalendarPeriodHasNoSeconds(): void
    {
        $trigger = new PeriodicalTrigger('P1M');

        $view = TriggerDescriber::describe($trigger);

        $this->assertSame(TriggerType::Periodic, $view->type);
        $this->assertNull($view->intervalSeconds);
        $this->assertSame('every P1M', $view->description);
    }

    public function testDecoratedTrigger(): void
    {
        $inner = new PeriodicalTrigger(60);
        $excluded = new ExcludeTimeTrigger($inner, new DateTimeImmutable('2026-12-24'), new DateTimeImmutable('2026-12-26'));
        $trigger = new JitterTrigger($excluded, 45);

        $view = TriggerDescriber::describe($trigger);

        $this->assertSame(TriggerType::Periodic, $view->type);
        $this->assertSame(45, $view->jitterSeconds);
        $this->assertSame(['JitterTrigger', 'ExcludeTimeTrigger'], $view->decorators);
        $this->assertStringContainsString('with 0-45 second jitter', $view->description);
        $this->assertStringContainsString('excluding from', $view->description);
    }

    public function testCallbackTrigger(): void
    {
        $trigger = new CallbackTrigger(static fn (): ?DateTimeImmutable => null, 'on demand');

        $view = TriggerDescriber::describe($trigger);

        $this->assertSame(TriggerType::Callback, $view->type);
        $this->assertSame('on demand', $view->description);
    }
}
