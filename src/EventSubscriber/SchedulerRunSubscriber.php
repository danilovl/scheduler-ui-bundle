<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\EventSubscriber;

use Danilovl\SchedulerUiBundle\DTO\{
    RunRecord,
    WorkerHeartbeat
};
use Danilovl\SchedulerUiBundle\Enum\{
    RunSource,
    RunStatus
};
use Danilovl\SchedulerUiBundle\Messenger\ManualRunStamp;
use Danilovl\SchedulerUiBundle\Service\{
    ManualRunner,
    RunHistoryStorage,
    RunInterrupter,
    ScheduleOverviewProvider,
    TaskPauseStorage,
    WorkerHeartbeatStorage
};
use Danilovl\SchedulerUiBundle\Util\MessageDescriber;
use Psr\Clock\ClockInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Event\{
    WorkerMessageFailedEvent,
    WorkerMessageHandledEvent,
    WorkerMessageReceivedEvent,
    WorkerRunningEvent,
    WorkerStartedEvent,
    WorkerStoppedEvent
};
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Scheduler\Messenger\ScheduledStamp;
use Symfony\Contracts\Service\ResetInterface;
use Throwable;

final class SchedulerRunSubscriber implements EventSubscriberInterface, ResetInterface
{
    private const int HEARTBEAT_INTERVAL = 10;

    /**
     * @var array<int, RunRecord>
     */
    private array $pendingRuns = [];

    /**
     * @var array<string, WorkerHeartbeat>
     */
    private array $heartbeats = [];

    public function __construct(
        private readonly RunHistoryStorage $runHistoryStorage,
        private readonly WorkerHeartbeatStorage $workerHeartbeatStorage,
        private readonly TaskPauseStorage $taskPauseStorage,
        private readonly RunInterrupter $runInterrupter,
        private readonly ClockInterface $clock
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            WorkerMessageReceivedEvent::class => ['onMessageReceived', -100],
            WorkerMessageHandledEvent::class => ['onMessageHandled', 100],
            WorkerMessageFailedEvent::class => ['onMessageFailed', 100],
            WorkerStartedEvent::class => 'onWorkerStarted',
            WorkerRunningEvent::class => 'onWorkerRunning',
            WorkerStoppedEvent::class => 'onWorkerStopped'
        ];
    }

    public function onMessageReceived(WorkerMessageReceivedEvent $event): void
    {
        if (!$event->shouldHandle()) {
            return;
        }

        $envelope = $event->getEnvelope();
        $receiverName = $event->getReceiverName();
        $record = $this->createRecord($envelope, $receiverName);

        if ($record === null) {
            return;
        }

        $isPaused = $record->source === RunSource::Scheduler && $this->taskPauseStorage->isPaused($record->scheduleName, $record->taskId);
        if ($isPaused) {
            $event->shouldHandle(false);
            $now = $this->clock->now();
            $skippedRecord = $record->finish(RunStatus::Skipped, $now);
            $this->runHistoryStorage->save($skippedRecord);

            return;
        }

        $messageKey = spl_object_id($envelope->getMessage());
        $this->pendingRuns[$messageKey] = $record;

        $this->runHistoryStorage->save($record);
    }

    public function onMessageHandled(WorkerMessageHandledEvent $event): void
    {
        $record = $this->takePendingRun($event->getEnvelope());
        if ($record === null) {
            return;
        }

        $now = $this->clock->now();
        $record = $record->finish(RunStatus::Success, $now);

        $this->runHistoryStorage->save($record);
    }

    public function onMessageFailed(WorkerMessageFailedEvent $event): void
    {
        $record = $this->takePendingRun($event->getEnvelope());
        if ($record === null) {
            return;
        }

        $exception = $event->getThrowable();
        if ($exception instanceof HandlerFailedException) {
            $wrappedExceptions = $exception->getWrappedExceptions();
            $exception = array_first($wrappedExceptions) ?? $exception;
        }

        $error = $this->formatError($exception);
        $now = $this->clock->now();
        $record = $record->finish(RunStatus::Failed, $now, $error);

        $this->runHistoryStorage->save($record);
    }

    public function onWorkerStarted(WorkerStartedEvent $event): void
    {
        $transports = $event->getWorker()->getMetadata()->getTransportNames();
        $now = $this->clock->now();
        $pid = $this->currentPid();

        foreach ($transports as $transport) {
            $isSchedulerTransport = $this->isSchedulerTransport($transport);
            if (!$isSchedulerTransport) {
                continue;
            }

            $heartbeat = new WorkerHeartbeat(
                transport: $transport,
                startedAt: $now,
                lastSeenAt: $now,
                pid: $pid
            );

            $this->heartbeats[$transport] = $heartbeat;
            $this->workerHeartbeatStorage->save($heartbeat);
            $this->runInterrupter->interruptOrphaned($transport, $heartbeat->pid);
        }
    }

    public function onWorkerRunning(WorkerRunningEvent $event): void
    {
        $now = $this->clock->now();

        foreach ($this->heartbeats as $transport => $heartbeat) {
            $elapsed = $now->getTimestamp() - $heartbeat->lastSeenAt->getTimestamp();
            if ($elapsed < self::HEARTBEAT_INTERVAL) {
                continue;
            }

            $heartbeat = $heartbeat->touch($now);
            $this->heartbeats[$transport] = $heartbeat;
            $this->workerHeartbeatStorage->save($heartbeat);
        }
    }

    public function onWorkerStopped(WorkerStoppedEvent $event): void
    {
        $now = $this->clock->now();

        foreach ($this->heartbeats as $heartbeat) {
            $stoppedHeartbeat = $heartbeat->touch($now, true);
            $this->workerHeartbeatStorage->save($stoppedHeartbeat);
        }

        $this->heartbeats = [];
    }

    public function reset(): void
    {
        $this->pendingRuns = [];
    }

    private function createRecord(Envelope $envelope, string $receiverName): ?RunRecord
    {
        $message = MessageDescriber::unwrap($envelope->getMessage());
        $startedAt = $this->clock->now();

        $manualRunStamp = $envelope->last(ManualRunStamp::class);
        if ($manualRunStamp instanceof ManualRunStamp) {
            return new RunRecord(
                id: $manualRunStamp->runId,
                scheduleName: $manualRunStamp->scheduleName,
                taskId: $manualRunStamp->taskId,
                source: RunSource::Manual,
                status: RunStatus::Running,
                startedAt: $startedAt,
                messageClass: $message::class,
                transport: $receiverName,
                pid: $this->currentPid()
            );
        }

        $scheduledStamp = $envelope->last(ScheduledStamp::class);
        $isSchedulerTransport = $this->isSchedulerTransport($receiverName);

        if (!$scheduledStamp instanceof ScheduledStamp || !$isSchedulerTransport) {
            return null;
        }

        $context = $scheduledStamp->messageContext;

        return new RunRecord(
            id: ManualRunner::generateId(),
            scheduleName: $context->name,
            taskId: $context->id,
            source: RunSource::Scheduler,
            status: RunStatus::Running,
            startedAt: $startedAt,
            scheduledAt: $context->triggeredAt,
            messageClass: $message::class,
            transport: $receiverName,
            pid: $this->currentPid()
        );
    }

    private function currentPid(): ?int
    {
        $pid = getmypid();

        return $pid === false ? null : $pid;
    }

    private function takePendingRun(Envelope $envelope): ?RunRecord
    {
        $messageKey = spl_object_id($envelope->getMessage());
        $record = $this->pendingRuns[$messageKey] ?? null;
        unset($this->pendingRuns[$messageKey]);

        return $record;
    }

    private function isSchedulerTransport(string $transport): bool
    {
        return str_starts_with($transport, ScheduleOverviewProvider::TRANSPORT_PREFIX);
    }

    private function formatError(Throwable $exception): string
    {
        $class = $exception::class;
        $message = $exception->getMessage();

        return sprintf('%s: %s', $class, $message);
    }
}
