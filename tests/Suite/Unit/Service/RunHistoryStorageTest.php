<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Suite\Unit\Service;

use Danilovl\SchedulerUiBundle\DTO\RunRecord;
use Danilovl\SchedulerUiBundle\Enum\{
    RunSource,
    RunStatus
};
use Danilovl\SchedulerUiBundle\Service\{
    ConfigurationProvider,
    RunHistoryStorage
};
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

class RunHistoryStorageTest extends TestCase
{
    private RunHistoryStorage $storage;

    protected function setUp(): void
    {
        $configurationProvider = new ConfigurationProvider(historySize: 3);
        $this->storage = new RunHistoryStorage(new ArrayAdapter, $configurationProvider);
    }

    public function testEmptyHistory(): void
    {
        $records = $this->storage->list('default', 'task');
        $last = $this->storage->last('default', 'task');

        $this->assertSame([], $records);
        $this->assertNull($last);
    }

    public function testNewestRecordIsFirst(): void
    {
        $this->storage->save($this->createRecord('a', '12:00:00'));
        $this->storage->save($this->createRecord('b', '12:05:00'));

        $records = $this->storage->list('default', 'task');
        $ids = array_map(static fn (RunRecord $record): string => $record->id, $records);

        $this->assertSame(['b', 'a'], $ids);
    }

    public function testSaveReplacesRecordWithSameId(): void
    {
        $record = $this->createRecord('a', '12:00:00');
        $this->storage->save($record);

        $finishedAt = new DateTimeImmutable('2026-06-15 12:00:02');
        $finished = $record->finish(RunStatus::Success, $finishedAt);
        $this->storage->save($finished);

        $records = $this->storage->list('default', 'task');

        $this->assertCount(1, $records);
        $this->assertSame(RunStatus::Success, $records[0]->status);
        $this->assertSame(2_000.0, $records[0]->durationMs);
    }

    public function testHistoryIsLimited(): void
    {
        foreach (['10', '11', '12', '13', '14'] as $minute) {
            $id = 'run-' . $minute;
            $time = '12:' . $minute . ':00';
            $this->storage->save($this->createRecord($id, $time));
        }

        $records = $this->storage->list('default', 'task');
        $ids = array_map(static fn (RunRecord $record): string => $record->id, $records);

        $this->assertSame(['run-14', 'run-13', 'run-12'], $ids);
    }

    public function testLastScheduledSkipsManualRuns(): void
    {
        $this->storage->save($this->createRecord('scheduled', '12:00:00'));
        $this->storage->save($this->createRecord('manual', '12:10:00', RunSource::Manual));

        $last = $this->storage->last('default', 'task');
        $lastScheduled = $this->storage->lastScheduled('default', 'task');

        $this->assertSame('manual', $last?->id);
        $this->assertSame('scheduled', $lastScheduled?->id);
    }

    public function testTasksAreIsolated(): void
    {
        $this->storage->save($this->createRecord('a', '12:00:00'));

        $otherTask = $this->storage->list('default', 'other');
        $otherSchedule = $this->storage->list('reports', 'task');

        $this->assertSame([], $otherTask);
        $this->assertSame([], $otherSchedule);
    }

    public function testClearRemovesHistory(): void
    {
        $this->storage->save($this->createRecord('a', '12:00:00'));
        $this->storage->clear('default', 'task');

        $records = $this->storage->list('default', 'task');

        $this->assertSame([], $records);
    }

    private function createRecord(
        string $id,
        string $time,
        RunSource $source = RunSource::Scheduler
    ): RunRecord {
        $dateTime = '2026-06-15 ' . $time;
        $startedAt = new DateTimeImmutable($dateTime);

        return new RunRecord(
            id: $id,
            scheduleName: 'default',
            taskId: 'task',
            source: $source,
            status: RunStatus::Running,
            startedAt: $startedAt,
            scheduledAt: $source === RunSource::Scheduler ? $startedAt : null
        );
    }
}
