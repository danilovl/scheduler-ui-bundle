<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Util;

use Danilovl\SchedulerUiBundle\DTO\{
    RunRecord,
    TaskStats
};
use Danilovl\SchedulerUiBundle\Enum\RunStatus;

final class TaskStatsCalculator
{
    /**
     * @param list<RunRecord> $history
     */
    public static function calculate(array $history): TaskStats
    {
        $success = 0;
        $failed = 0;
        $skipped = 0;
        $durations = [];
        $recentStatuses = [];
        $lastFailure = null;

        foreach ($history as $record) {
            $status = $record->status;
            $recentStatuses[] = $status->value;

            if ($status === RunStatus::Success) {
                $success++;
            }

            if ($status === RunStatus::Failed || $status === RunStatus::Interrupted) {
                $failed++;
                $lastFailure ??= $record;
            }

            if ($status === RunStatus::Skipped) {
                $skipped++;

                continue;
            }

            $isFinished = $status->isFinished();

            if ($isFinished && $record->durationMs !== null) {
                $durations[] = $record->durationMs;
            }
        }

        $completed = $success + $failed;
        $successRate = $completed > 0 ? round($success / $completed * 100, 1) : null;
        $averageDuration = null;
        $maxDuration = null;

        if ($durations !== []) {
            $durationSum = array_sum($durations);
            $durationCount = count($durations);
            $averageDuration = round($durationSum / $durationCount, 2);
            $maxDuration = max($durations);
        }

        return new TaskStats(
            total: count($history),
            success: $success,
            failed: $failed,
            skipped: $skipped,
            successRate: $successRate,
            averageDurationMs: $averageDuration,
            maxDurationMs: $maxDuration,
            recentStatuses: array_reverse($recentStatuses),
            lastFailure: $lastFailure
        );
    }
}
