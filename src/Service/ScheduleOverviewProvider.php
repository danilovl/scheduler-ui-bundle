<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Service;

use Danilovl\SchedulerUiBundle\DTO\{
    ActivityView,
    MessageView,
    RunRecord,
    ScheduleOverview,
    ScheduleView,
    TaskView,
    UpcomingRun,
    WorkerHeartbeat,
    WorkerView
};
use Danilovl\SchedulerUiBundle\Enum\{
    RunSource,
    RunStatus,
    TaskState,
    WorkerState
};
use Danilovl\SchedulerUiBundle\Util\{
    ClassNameHelper,
    MessageDescriber,
    NextRunCalculator,
    TaskStatsCalculator,
    TriggerDescriber
};
use DateTimeImmutable;
use Psr\Clock\ClockInterface;
use Stringable;
use Symfony\Component\Scheduler\Generator\MessageContext;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Trigger\TriggerInterface;
use Throwable;

final readonly class ScheduleOverviewProvider
{
    public const string TRANSPORT_PREFIX = 'scheduler_';

    private const int UPCOMING_PER_TASK_LIMIT = 200;

    private const int UPCOMING_TOTAL_LIMIT = 1_000;

    public function __construct(
        private ScheduleRegistry $scheduleRegistry,
        private RunHistoryStorage $runHistoryStorage,
        private WorkerHeartbeatStorage $workerHeartbeatStorage,
        private TaskPauseStorage $taskPauseStorage,
        private ConfigurationProvider $configurationProvider,
        private ClockInterface $clock
    ) {}

    public function getOverview(): ScheduleOverview
    {
        $now = $this->clock->now();

        $schedules = [];
        $names = $this->scheduleRegistry->getNames();

        foreach ($names as $name) {
            $schedules[] = $this->buildSchedule($name, $now);
        }

        $generatedAt = RunRecord::formatDate($now) ?? '';

        return new ScheduleOverview($generatedAt, $schedules);
    }

    public function getScheduleView(string $name): ?ScheduleView
    {
        $hasSchedule = $this->scheduleRegistry->has($name);
        if (!$hasSchedule) {
            return null;
        }

        $now = $this->clock->now();

        return $this->buildSchedule($name, $now);
    }

    public function getActivity(int $hours, int $runsLimit): ActivityView
    {
        $now = $this->clock->now();
        $untilModifier = sprintf('+%d hours', $hours);
        $until = $now->modify($untilModifier);
        $runs = [];
        $upcoming = [];

        $names = $this->scheduleRegistry->getNames();
        foreach ($names as $name) {
            try {
                $provider = $this->scheduleRegistry->getProvider($name);
                $schedule = $provider?->getSchedule();
            } catch (Throwable) {
                continue;
            }

            if ($schedule === null) {
                continue;
            }

            $transport = self::transportName($name);
            $heartbeat = $this->workerHeartbeatStorage->get($transport);
            $recurringMessages = $schedule->getRecurringMessages();

            foreach ($recurringMessages as $recurringMessage) {
                $taskId = $recurringMessage->getId();
                $history = $this->runHistoryStorage->list($name, $taskId);
                $runs = [...$runs, ...$history];

                $isPaused = $this->taskPauseStorage->isPaused($name, $taskId);
                if ($isPaused) {
                    continue;
                }

                $trigger = $recurringMessage->getTrigger();

                try {
                    $this->anchorTrigger($trigger, $history, $heartbeat);
                    $runDates = NextRunCalculator::runsUntil($trigger, $now, $until, self::UPCOMING_PER_TASK_LIMIT);
                } catch (Throwable) {
                    continue;
                }

                foreach ($runDates as $runDate) {
                    $upcoming[] = new UpcomingRun(
                        scheduleName: $name,
                        taskId: $taskId,
                        runAt: RunRecord::formatDate($runDate) ?? ''
                    );
                }
            }
        }

        usort($runs, static fn (RunRecord $a, RunRecord $b): int => $b->startedAt <=> $a->startedAt);
        usort($upcoming, static fn (UpcomingRun $a, UpcomingRun $b): int => $a->runAt <=> $b->runAt);

        $upcomingCount = count($upcoming);
        $upcomingTruncated = $upcomingCount > self::UPCOMING_TOTAL_LIMIT;

        return new ActivityView(
            generatedAt: RunRecord::formatDate($now) ?? '',
            until: RunRecord::formatDate($until) ?? '',
            hours: $hours,
            runs: array_slice($runs, 0, $runsLimit),
            upcoming: array_slice($upcoming, 0, self::UPCOMING_TOTAL_LIMIT),
            upcomingTruncated: $upcomingTruncated
        );
    }

    public static function transportName(string $scheduleName): string
    {
        return self::TRANSPORT_PREFIX . $scheduleName;
    }

    private function buildSchedule(string $name, DateTimeImmutable $now): ScheduleView
    {
        $transport = self::transportName($name);
        $heartbeat = $this->workerHeartbeatStorage->get($transport);
        $worker = $this->buildWorker($transport, $heartbeat, $now);

        try {
            $provider = $this->scheduleRegistry->getProvider($name);
            $schedule = $provider?->getSchedule();
        } catch (Throwable $exception) {
            return new ScheduleView(
                name: $name,
                transport: $transport,
                worker: $worker,
                error: $exception->getMessage()
            );
        }

        if ($provider === null || $schedule === null) {
            return new ScheduleView(name: $name, transport: $transport, worker: $worker);
        }

        $tasks = [];
        $recurringMessages = $schedule->getRecurringMessages();

        foreach ($recurringMessages as $recurringMessage) {
            $tasks[] = $this->buildTask($name, $recurringMessage, $now, $heartbeat);
        }

        $lock = $schedule->getLock();

        return new ScheduleView(
            name: $name,
            transport: $transport,
            worker: $worker,
            providerClass: $provider::class,
            stateful: $schedule->getState() !== null,
            lock: $lock !== null ? ClassNameHelper::short($lock::class) : null,
            processOnlyLastMissedRun: $schedule->shouldProcessOnlyLastMissedRun(),
            tasks: $tasks
        );
    }

    private function buildTask(
        string $scheduleName,
        RecurringMessage $recurringMessage,
        DateTimeImmutable $now,
        ?WorkerHeartbeat $heartbeat
    ): TaskView {
        $taskId = $recurringMessage->getId();
        $trigger = $recurringMessage->getTrigger();
        $triggerView = TriggerDescriber::describe($trigger);
        $provider = $recurringMessage->getProvider();
        $providerDescription = $provider instanceof Stringable ? (string) $provider : ClassNameHelper::short($provider::class);

        $history = $this->runHistoryStorage->list($scheduleName, $taskId);
        $lastRun = $history[0] ?? null;
        $pause = $this->taskPauseStorage->get($scheduleName, $taskId);
        $isPaused = $pause !== null;

        $error = null;
        $messages = [];

        try {
            $context = new MessageContext($scheduleName, $taskId, $trigger, $now);
            $generatedMessages = $recurringMessage->getMessages($context);

            foreach ($generatedMessages as $message) {
                $messages[] = MessageDescriber::describe($message);
            }
        } catch (Throwable $exception) {
            $error = $exception->getMessage();
        }

        $expectedRunAt = null;
        $nextRuns = [];

        try {
            $expectedRunAt = $this->anchorTrigger($trigger, $history, $heartbeat);
            $nextRuns = NextRunCalculator::nextRuns($trigger, $now, $this->configurationProvider->nextRunsCount);
        } catch (Throwable $exception) {
            $error ??= $exception->getMessage();
        }

        $isOverdue = NextRunCalculator::isOverdue($expectedRunAt, $now, $this->configurationProvider->overdueTolerance);
        $overdue = $isOverdue && !$isPaused;
        $isStalled = $this->isStalled($lastRun, $heartbeat);
        $state = $this->resolveState(
            lastRun: $lastRun,
            overdue: $overdue,
            error: $error,
            nextRuns: $nextRuns,
            isPaused: $isPaused,
            isStalled: $isStalled
        );

        $title = $this->resolveTitle($messages, $providerDescription);
        $formattedRuns = array_map(static fn (DateTimeImmutable $date): string => RunRecord::formatDate($date) ?? '', $nextRuns);

        return new TaskView(
            id: $taskId,
            scheduleName: $scheduleName,
            title: $title,
            provider: $providerDescription,
            trigger: $triggerView,
            state: $state,
            messages: $messages,
            nextRunAt: $formattedRuns[0] ?? null,
            nextRuns: $formattedRuns,
            expectedRunAt: RunRecord::formatDate($expectedRunAt),
            overdue: $overdue,
            lastRun: $lastRun,
            error: $error,
            paused: $isPaused,
            pausedAt: RunRecord::formatDate($pause?->pausedAt),
            stats: TaskStatsCalculator::calculate($history),
            stalled: $isStalled
        );
    }

    /**
     * @param list<RunRecord> $history
     */
    private function anchorTrigger(
        TriggerInterface $trigger,
        array $history,
        ?WorkerHeartbeat $heartbeat
    ): ?DateTimeImmutable {
        $lastScheduled = array_find($history, static fn (RunRecord $record): bool => $record->scheduledAt !== null);
        $lastScheduledAt = $lastScheduled?->scheduledAt;

        if ($lastScheduledAt !== null) {
            return $trigger->getNextRunDate($lastScheduledAt);
        }

        if ($heartbeat !== null && !$heartbeat->stopped) {
            $trigger->getNextRunDate($heartbeat->startedAt);
        }

        return null;
    }

    /**
     * @param list<DateTimeImmutable> $nextRuns
     */
    private function resolveState(
        ?RunRecord $lastRun,
        bool $overdue,
        ?string $error,
        array $nextRuns,
        bool $isPaused,
        bool $isStalled
    ): TaskState {
        if ($error !== null) {
            return TaskState::Error;
        }

        $isRunning = $lastRun?->status === RunStatus::Running;

        if ($isRunning && !$isStalled) {
            return TaskState::Running;
        }

        if ($isPaused) {
            return TaskState::Paused;
        }

        if ($isStalled) {
            return TaskState::Stalled;
        }

        if ($overdue) {
            return TaskState::Overdue;
        }

        if ($lastRun?->status === RunStatus::Failed || $lastRun?->status === RunStatus::Interrupted) {
            return TaskState::Failed;
        }

        if ($lastRun?->status === RunStatus::Queued) {
            return TaskState::Queued;
        }

        if (count($nextRuns) === 0) {
            return TaskState::Finished;
        }

        return $lastRun === null ? TaskState::Never : TaskState::Ok;
    }

    private function isStalled(?RunRecord $lastRun, ?WorkerHeartbeat $heartbeat): bool
    {
        if ($lastRun === null || $heartbeat === null || $lastRun->status !== RunStatus::Running) {
            return false;
        }

        $isOtherTransport = $lastRun->transport !== null && $lastRun->transport !== $heartbeat->transport;
        $isWebRun = $lastRun->pid === null && $lastRun->source === RunSource::Manual;

        if ($isOtherTransport || $isWebRun) {
            return false;
        }

        if ($heartbeat->stopped) {
            return $heartbeat->lastSeenAt >= $lastRun->startedAt;
        }

        $isRestartedAfterRun = $heartbeat->startedAt > $lastRun->startedAt;

        return $isRestartedAfterRun && $lastRun->pid !== $heartbeat->pid;
    }

    /**
     * @param list<MessageView> $messages
     */
    private function resolveTitle(array $messages, string $providerDescription): string
    {
        $first = $messages[0] ?? null;
        if ($first === null) {
            return $providerDescription;
        }

        $count = count($messages);
        if ($count === 1) {
            return $first->shortClass;
        }

        $more = $count - 1;

        return sprintf('%s (+%d)', $first->shortClass, $more);
    }

    private function buildWorker(
        string $transport,
        ?WorkerHeartbeat $heartbeat,
        DateTimeImmutable $now
    ): WorkerView {
        $command = sprintf('php bin/console messenger:consume %s', $transport);

        if ($heartbeat === null) {
            return new WorkerView(state: WorkerState::Unknown, transport: $transport, command: $command);
        }

        $silenceSeconds = $now->getTimestamp() - $heartbeat->lastSeenAt->getTimestamp();

        $state = match (true) {
            $heartbeat->stopped => WorkerState::Stopped,
            $silenceSeconds > $this->configurationProvider->workerTimeout => WorkerState::Stale,
            default => WorkerState::Running
        };

        return new WorkerView(
            state: $state,
            transport: $transport,
            command: $command,
            startedAt: RunRecord::formatDate($heartbeat->startedAt),
            lastSeenAt: RunRecord::formatDate($heartbeat->lastSeenAt),
            pid: $heartbeat->pid
        );
    }
}
