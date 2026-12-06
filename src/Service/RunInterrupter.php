<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Service;

use Danilovl\SchedulerUiBundle\DTO\RunRecord;
use Danilovl\SchedulerUiBundle\Enum\RunStatus;
use Danilovl\SchedulerUiBundle\Util\ProcessChecker;
use Psr\Clock\ClockInterface;
use Symfony\Component\Scheduler\RecurringMessage;
use Throwable;

final readonly class RunInterrupter
{
    public const string MANUAL_ERROR = 'Marked as interrupted manually.';

    private const string WORKER_ERROR = 'Worker process %d stopped before the run finished.';

    public function __construct(
        private ScheduleRegistry $scheduleRegistry,
        private RunHistoryStorage $runHistoryStorage,
        private ClockInterface $clock
    ) {}

    public function interruptManually(RunRecord $record): RunRecord
    {
        $now = $this->clock->now();
        $interrupted = $record->interrupt($now, self::MANUAL_ERROR);
        $this->runHistoryStorage->save($interrupted);

        return $interrupted;
    }

    /**
     * @return list<RunRecord>
     */
    public function interruptOrphaned(string $transport, ?int $currentPid): array
    {
        $isSchedulerTransport = str_starts_with($transport, ScheduleOverviewProvider::TRANSPORT_PREFIX);
        if (!$isSchedulerTransport) {
            return [];
        }

        $prefixLength = mb_strlen(ScheduleOverviewProvider::TRANSPORT_PREFIX);
        $scheduleName = mb_substr($transport, $prefixLength);

        try {
            $schedule = $this->scheduleRegistry->getSchedule($scheduleName);
        } catch (Throwable) {
            return [];
        }

        if ($schedule === null) {
            return [];
        }

        $interrupted = [];
        $recurringMessages = $schedule->getRecurringMessages();

        foreach ($recurringMessages as $recurringMessage) {
            $records = $this->interruptTaskRuns($scheduleName, $recurringMessage, $transport, $currentPid);
            $interrupted = [...$interrupted, ...$records];
        }

        return $interrupted;
    }

    /**
     * @return list<RunRecord>
     */
    private function interruptTaskRuns(
        string $scheduleName,
        RecurringMessage $recurringMessage,
        string $transport,
        ?int $currentPid
    ): array {
        $taskId = $recurringMessage->getId();
        $records = $this->runHistoryStorage->list($scheduleName, $taskId);
        $interrupted = [];

        foreach ($records as $record) {
            $isOrphaned = $this->isOrphaned($record, $transport, $currentPid);
            if (!$isOrphaned) {
                continue;
            }

            $now = $this->clock->now();
            $error = sprintf(self::WORKER_ERROR, $record->pid);
            $interruptedRecord = $record->interrupt($now, $error);

            $this->runHistoryStorage->save($interruptedRecord);
            $interrupted[] = $interruptedRecord;
        }

        return $interrupted;
    }

    private function isOrphaned(
        RunRecord $record,
        string $transport,
        ?int $currentPid
    ): bool {
        if ($record->status !== RunStatus::Running || $record->transport !== $transport) {
            return false;
        }

        $pid = $record->pid;

        if ($pid === null || $pid === $currentPid) {
            return false;
        }

        $isAlive = ProcessChecker::isAlive($pid);

        return $isAlive === false;
    }
}
