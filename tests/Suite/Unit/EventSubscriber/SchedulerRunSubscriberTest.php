<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Suite\Unit\EventSubscriber;

use Danilovl\SchedulerUiBundle\Enum\{
    RunSource,
    RunStatus
};
use Danilovl\SchedulerUiBundle\EventSubscriber\SchedulerRunSubscriber;
use Danilovl\SchedulerUiBundle\Messenger\ManualRunStamp;
use Danilovl\SchedulerUiBundle\Service\{
    ConfigurationProvider,
    RunHistoryStorage,
    RunInterrupter,
    ScheduleRegistry,
    TaskPauseStorage,
    WorkerHeartbeatStorage
};
use Danilovl\SchedulerUiBundle\Tests\Support\Mock\Message\ReportMessage;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\Messenger\{
    Envelope,
    Worker,
    WorkerMetadata
};
use Symfony\Component\Messenger\Event\{
    WorkerMessageFailedEvent,
    WorkerMessageHandledEvent,
    WorkerMessageReceivedEvent,
    WorkerRunningEvent,
    WorkerStartedEvent,
    WorkerStoppedEvent
};
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Scheduler\Generator\MessageContext;
use Symfony\Component\Scheduler\Messenger\ScheduledStamp;
use Symfony\Component\Scheduler\Trigger\PeriodicalTrigger;

class SchedulerRunSubscriberTest extends TestCase
{
    private MockClock $clock;

    private RunHistoryStorage $runHistoryStorage;

    private WorkerHeartbeatStorage $workerHeartbeatStorage;

    private SchedulerRunSubscriber $subscriber;

    protected function setUp(): void
    {
        $cache = new ArrayAdapter;
        $this->clock = new MockClock('2026-06-15 12:00:00');
        $this->runHistoryStorage = new RunHistoryStorage($cache, new ConfigurationProvider);
        $this->workerHeartbeatStorage = new WorkerHeartbeatStorage($cache);
        $taskPauseStorage = new TaskPauseStorage($cache);
        $scheduleRegistry = new ScheduleRegistry(new ServiceLocator([]), []);
        $runInterrupter = new RunInterrupter($scheduleRegistry, $this->runHistoryStorage, $this->clock);
        $this->subscriber = new SchedulerRunSubscriber(
            runHistoryStorage: $this->runHistoryStorage,
            workerHeartbeatStorage: $this->workerHeartbeatStorage,
            taskPauseStorage: $taskPauseStorage,
            runInterrupter: $runInterrupter,
            clock: $this->clock
        );
    }

    public function testScheduledRunIsRecorded(): void
    {
        $envelope = $this->createScheduledEnvelope();

        $receivedEvent = new WorkerMessageReceivedEvent($envelope, 'scheduler_default');
        $this->subscriber->onMessageReceived($receivedEvent);

        $running = $this->runHistoryStorage->last('default', 'task-1');
        $this->assertSame(RunStatus::Running, $running?->status);

        $this->clock->sleep(1.5);
        $handledEvent = new WorkerMessageHandledEvent($envelope, 'scheduler_default');
        $this->subscriber->onMessageHandled($handledEvent);

        $records = $this->runHistoryStorage->list('default', 'task-1');
        $record = $records[0];
        $scheduledAt = $record->scheduledAt?->format('H:i:s');

        $this->assertCount(1, $records);
        $this->assertSame(RunStatus::Success, $record->status);
        $this->assertSame(RunSource::Scheduler, $record->source);
        $this->assertSame(1_500.0, $record->durationMs);
        $this->assertSame('11:59:58', $scheduledAt);
        $this->assertSame(ReportMessage::class, $record->messageClass);
        $this->assertSame('scheduler_default', $record->transport);
    }

    public function testFailedRunStoresError(): void
    {
        $envelope = $this->createScheduledEnvelope();
        $receivedEvent = new WorkerMessageReceivedEvent($envelope, 'scheduler_default');
        $this->subscriber->onMessageReceived($receivedEvent);

        $exception = new RuntimeException('Disk full');
        $handlerFailedException = new HandlerFailedException($envelope, [$exception]);
        $failedEvent = new WorkerMessageFailedEvent($envelope, 'scheduler_default', $handlerFailedException);
        $this->subscriber->onMessageFailed($failedEvent);

        $record = $this->runHistoryStorage->last('default', 'task-1');

        $this->assertSame(RunStatus::Failed, $record?->status);
        $this->assertSame('RuntimeException: Disk full', $record->error);
    }

    public function testOtherTransportsAreIgnored(): void
    {
        $envelope = $this->createScheduledEnvelope();

        $receivedEvent = new WorkerMessageReceivedEvent($envelope, 'async');
        $this->subscriber->onMessageReceived($receivedEvent);

        $records = $this->runHistoryStorage->list('default', 'task-1');

        $this->assertSame([], $records);
    }

    public function testMessageWithoutStampIsIgnored(): void
    {
        $message = new ReportMessage('daily', 1);
        $envelope = new Envelope($message);

        $receivedEvent = new WorkerMessageReceivedEvent($envelope, 'scheduler_default');
        $this->subscriber->onMessageReceived($receivedEvent);

        $handledEvent = new WorkerMessageHandledEvent($envelope, 'scheduler_default');
        $this->subscriber->onMessageHandled($handledEvent);

        $records = $this->runHistoryStorage->list('default', 'task-1');

        $this->assertSame([], $records);
    }

    public function testQueuedManualRunIsCompleted(): void
    {
        $message = new ReportMessage('daily', 1);
        $stamp = new ManualRunStamp('manual-1', 'default', 'task-1');
        $envelope = new Envelope($message, [$stamp]);

        $receivedEvent = new WorkerMessageReceivedEvent($envelope, 'async');
        $this->subscriber->onMessageReceived($receivedEvent);

        $handledEvent = new WorkerMessageHandledEvent($envelope, 'async');
        $this->subscriber->onMessageHandled($handledEvent);

        $record = $this->runHistoryStorage->last('default', 'task-1');

        $this->assertSame('manual-1', $record?->id);
        $this->assertSame(RunSource::Manual, $record->source);
        $this->assertSame(RunStatus::Success, $record->status);
        $this->assertSame('async', $record->transport);
    }

    public function testWorkerHeartbeat(): void
    {
        $worker = $this->createStub(Worker::class);
        $metadata = new WorkerMetadata([
            'transportNames' => ['scheduler_default', 'async']
        ]);
        $worker->method('getMetadata')->willReturn($metadata);

        $this->subscriber->onWorkerStarted(new WorkerStartedEvent($worker));

        $started = $this->workerHeartbeatStorage->get('scheduler_default');
        $asyncHeartbeat = $this->workerHeartbeatStorage->get('async');

        $this->assertNotNull($started);
        $this->assertNull($asyncHeartbeat);

        $this->clock->sleep(5);
        $runningEvent = new WorkerRunningEvent($worker, true);
        $this->subscriber->onWorkerRunning($runningEvent);
        $notTouched = $this->workerHeartbeatStorage->get('scheduler_default');
        $this->assertEquals($started->lastSeenAt, $notTouched?->lastSeenAt);

        $this->clock->sleep(10);
        $this->subscriber->onWorkerRunning($runningEvent);
        $touched = $this->workerHeartbeatStorage->get('scheduler_default');
        $touchedAt = $touched?->lastSeenAt->format('H:i:s');
        $this->assertSame('12:00:15', $touchedAt);

        $this->subscriber->onWorkerStopped(new WorkerStoppedEvent($worker));
        $stopped = $this->workerHeartbeatStorage->get('scheduler_default');
        $this->assertTrue($stopped?->stopped);
    }

    private function createScheduledEnvelope(): Envelope
    {
        $message = new ReportMessage('daily', 1);
        $trigger = new PeriodicalTrigger(60);
        $triggeredAt = new DateTimeImmutable('2026-06-15 11:59:58');
        $context = new MessageContext('default', 'task-1', $trigger, $triggeredAt);

        return new Envelope($message, [new ScheduledStamp($context)]);
    }
}
