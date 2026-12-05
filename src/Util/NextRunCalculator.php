<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Util;

use DateTimeImmutable;
use Symfony\Component\Scheduler\Trigger\TriggerInterface;

final class NextRunCalculator
{
    /**
     * @return list<DateTimeImmutable>
     */
    public static function nextRuns(
        TriggerInterface $trigger,
        DateTimeImmutable $from,
        int $count
    ): array {
        $runs = [];
        $current = $from;

        while (count($runs) < $count) {
            $next = $trigger->getNextRunDate($current);

            if ($next === null || $next <= $current) {
                break;
            }

            $runs[] = $next;
            $current = $next;
        }

        return $runs;
    }

    /**
     * @return list<DateTimeImmutable>
     */
    public static function runsUntil(
        TriggerInterface $trigger,
        DateTimeImmutable $from,
        DateTimeImmutable $until,
        int $limit
    ): array {
        $runs = [];
        $current = $from;

        while (count($runs) < $limit) {
            $next = $trigger->getNextRunDate($current);

            if ($next === null || $next <= $current || $next > $until) {
                break;
            }

            $runs[] = $next;
            $current = $next;
        }

        return $runs;
    }

    public static function isOverdue(
        ?DateTimeImmutable $expectedRunAt,
        DateTimeImmutable $now,
        int $toleranceSeconds
    ): bool {
        if ($expectedRunAt === null) {
            return false;
        }

        $deadline = $expectedRunAt->getTimestamp() + $toleranceSeconds;

        return $deadline < $now->getTimestamp();
    }
}
