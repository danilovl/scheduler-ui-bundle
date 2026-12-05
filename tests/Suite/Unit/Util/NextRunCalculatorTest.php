<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Suite\Unit\Util;

use Danilovl\SchedulerUiBundle\Util\NextRunCalculator;
use DateTimeImmutable;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Scheduler\Trigger\{
    CallbackTrigger,
    CronExpressionTrigger,
    PeriodicalTrigger
};

class NextRunCalculatorTest extends TestCase
{
    public function testCronNextRuns(): void
    {
        $trigger = CronExpressionTrigger::fromSpec('30 3 * * *');
        $from = new DateTimeImmutable('2026-06-15 12:00:00');

        $runs = NextRunCalculator::nextRuns($trigger, $from, 3);
        $formatted = $this->format($runs);

        $this->assertSame(['2026-06-16 03:30', '2026-06-17 03:30', '2026-06-18 03:30'], $formatted);
    }

    public function testPeriodicNextRunsUseAnchor(): void
    {
        $trigger = new PeriodicalTrigger('15 minutes', '2026-06-15 11:50:00');
        $from = new DateTimeImmutable('2026-06-15 12:00:00');

        $runs = NextRunCalculator::nextRuns($trigger, $from, 2);
        $formatted = $this->format($runs);

        $this->assertSame(['2026-06-15 12:05', '2026-06-15 12:20'], $formatted);
    }

    public function testFinishedTriggerHasNoRuns(): void
    {
        $trigger = new PeriodicalTrigger(60, '2026-01-01 00:00:00', '2026-02-01 00:00:00');
        $from = new DateTimeImmutable('2026-06-15 12:00:00');

        $runs = NextRunCalculator::nextRuns($trigger, $from, 5);

        $this->assertSame([], $runs);
    }

    public function testStopsWhenTriggerDoesNotAdvance(): void
    {
        $fixed = new DateTimeImmutable('2026-06-15 13:00:00');
        $trigger = new CallbackTrigger(static fn (): DateTimeImmutable => $fixed, 'fixed');
        $from = new DateTimeImmutable('2026-06-15 12:00:00');

        $runs = NextRunCalculator::nextRuns($trigger, $from, 5);

        $this->assertCount(1, $runs);
    }

    #[DataProvider('provideIsOverdueCases')]
    public function testIsOverdue(
        ?string $expected,
        int $tolerance,
        bool $result
    ): void {
        $expectedRunAt = $expected !== null ? new DateTimeImmutable($expected) : null;
        $now = new DateTimeImmutable('2026-06-15 12:00:00');

        $isOverdue = NextRunCalculator::isOverdue($expectedRunAt, $now, $tolerance);

        $this->assertSame($result, $isOverdue);
    }

    public static function provideIsOverdueCases(): Generator
    {
        yield 'no expected run' => [null, 60, false];
        yield 'future run' => ['2026-06-15 12:05:00', 60, false];
        yield 'within tolerance' => ['2026-06-15 11:59:30', 60, false];
        yield 'beyond tolerance' => ['2026-06-15 11:58:00', 60, true];
        yield 'zero tolerance' => ['2026-06-15 11:59:59', 0, true];
    }

    /**
     * @param list<DateTimeImmutable> $runs
     * @return list<string>
     */
    private function format(array $runs): array
    {
        return array_map(static fn (DateTimeImmutable $date): string => $date->format('Y-m-d H:i'), $runs);
    }
}
