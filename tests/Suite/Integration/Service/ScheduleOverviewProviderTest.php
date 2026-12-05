<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Suite\Integration\Service;

use Danilovl\SchedulerUiBundle\DTO\{
    RunRecord,
    TaskView,
    WorkerHeartbeat
};
use Danilovl\SchedulerUiBundle\Enum\{
    RunSource,
    RunStatus,
    TaskState,
    WorkerState
};
use Danilovl\SchedulerUiBundle\Service\{
    RunHistoryStorage,
    ScheduleOverviewProvider,
    ScheduleRegistry,
    WorkerHeartbeatStorage
};
use Danilovl\SchedulerUiBundle\Tests\Support\TestCase\KernelTestCase;
use DateTimeImmutable;

class ScheduleOverviewProviderTest extends KernelTestCase
{
    private ScheduleOverviewProvider $provider;

    private RunHistoryStorage $runHistoryStorage;

    protected function setUp(): void
    {
        $this->bootKernel();

        $this->provider = $this->getService(ScheduleOverviewProvider::class);
        $this->runHistoryStorage = $this->getService(RunHistoryStorage::class);
    }

    public function testRegistryKnowsSchedules(): void
    {
        $registry = $this->getService(ScheduleRegistry::class);

        $names = $registry->getNames();
        $hasTest = $registry->has('test');
        $hasMissing = $registry->has('missing');

        $this->assertSame(['default', 'reports', 'test'], $names);
        $this->assertTrue($hasTest);
        $this->assertFalse($hasMissing);
    }

    public function testMissedRunIsOverdue(): void
    {
        $task = $this->getTask('ReportMessage');
        $this->saveScheduledRun($task->id, '2026-06-15 11:00:00', RunStatus::Success);

        $task = $this->getTask('ReportMessage');

        $this->assertTrue($task->overdue);
        $this->assertSame(TaskState::Overdue, $task->state);
        $this->assertSame('2026-06-15T11:05:00.000+00:00', $task->expectedRunAt);
    }

    public function testRecentRunIsOk(): void
    {
        $task = $this->getTask('ReportMessage');
        $this->saveScheduledRun($task->id, '2026-06-15 11:58:00', RunStatus::Success);

        $task = $this->getTask('ReportMessage');

        $this->assertFalse($task->overdue);
        $this->assertSame(TaskState::Ok, $task->state);
        $this->assertSame('2026-06-15T12:05:00.000+00:00', $task->nextRunAt);
    }

    public function testLastRunAnchorsPeriodicTrigger(): void
    {
        $task = $this->getTask('AsyncMessage', 'reports');
        $this->saveScheduledRun($task->id, '2026-06-15 11:59:50', RunStatus::Success, 'reports');

        $task = $this->getTask('AsyncMessage', 'reports');

        $this->assertSame('2026-06-15T12:00:20.000+00:00', $task->nextRunAt);
        $this->assertSame('2026-06-15T12:00:50.000+00:00', $task->nextRuns[1]);
    }

    public function testFailedRunState(): void
    {
        $task = $this->getTask('CleanupMessage');
        $this->saveScheduledRun($task->id, '2026-06-15 03:00:00', RunStatus::Failed);

        $task = $this->getTask('CleanupMessage');

        $this->assertSame(TaskState::Failed, $task->state);
    }

    public function testRunningRunState(): void
    {
        $task = $this->getTask('CleanupMessage');
        $this->saveScheduledRun($task->id, '2026-06-15 03:00:00', RunStatus::Running);

        $task = $this->getTask('CleanupMessage');

        $this->assertSame(TaskState::Running, $task->state);
    }

    public function testWorkerStates(): void
    {
        $storage = $this->getService(WorkerHeartbeatStorage::class);
        $startedAt = new DateTimeImmutable('2026-06-15 11:00:00');

        $running = new WorkerHeartbeat('scheduler_test', $startedAt, new DateTimeImmutable('2026-06-15 11:59:30'));
        $stale = new WorkerHeartbeat('scheduler_reports', $startedAt, new DateTimeImmutable('2026-06-15 11:30:00'));
        $stopped = new WorkerHeartbeat('scheduler_default', $startedAt, $startedAt, true);

        $storage->save($running);
        $storage->save($stale);
        $storage->save($stopped);

        $overview = $this->provider->getOverview();
        $states = array_map(static fn ($schedule): WorkerState => $schedule->worker->state, $overview->schedules);

        $this->assertSame([WorkerState::Stopped, WorkerState::Stale, WorkerState::Running], $states);
    }

    public function testUnknownScheduleView(): void
    {
        $view = $this->provider->getScheduleView('missing');

        $this->assertNull($view);
    }

    private function getTask(string $title, string $scheduleName = 'test'): TaskView
    {
        $schedule = $this->provider->getScheduleView($scheduleName);
        $this->assertNotNull($schedule);

        $task = array_find($schedule->tasks, static fn (TaskView $task): bool => $task->title === $title);
        $this->assertNotNull($task);

        return $task;
    }

    private function saveScheduledRun(
        string $taskId,
        string $scheduledAt,
        RunStatus $status,
        string $scheduleName = 'test'
    ): void {
        $date = new DateTimeImmutable($scheduledAt);
        $id = 'run-' . $taskId;
        $record = new RunRecord(
            id: $id,
            scheduleName: $scheduleName,
            taskId: $taskId,
            source: RunSource::Scheduler,
            status: $status,
            startedAt: $date,
            scheduledAt: $date
        );

        $this->runHistoryStorage->save($record);
    }
}
