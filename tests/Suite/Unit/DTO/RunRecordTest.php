<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Suite\Unit\DTO;

use Danilovl\SchedulerUiBundle\DTO\RunRecord;
use Danilovl\SchedulerUiBundle\Enum\{
    RunSource,
    RunStatus
};
use DateTimeImmutable;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RunRecordTest extends TestCase
{
    public function testFinishCalculatesDuration(): void
    {
        $record = $this->createRecord();
        $finishedAt = new DateTimeImmutable('2026-06-15 12:00:01.250');

        $finished = $record->finish(RunStatus::Failed, $finishedAt, 'Boom');

        $this->assertSame(RunStatus::Failed, $finished->status);
        $this->assertSame(1_250.0, $finished->durationMs);
        $this->assertSame('Boom', $finished->error);
        $this->assertSame($record->id, $finished->id);
        $this->assertSame(RunStatus::Running, $record->status);
    }

    public function testArrayRoundTrip(): void
    {
        $finishedAt = new DateTimeImmutable('2026-06-15 12:00:00.500');
        $record = $this->createRecord()->finish(RunStatus::Success, $finishedAt);

        $data = $record->toArray();
        $restored = RunRecord::fromArray($data);

        $this->assertNotNull($restored);
        $this->assertSame($data, $restored->toArray());
        $this->assertSame('2026-06-15T11:59:00.000+00:00', $data['scheduledAt']);
    }

    public function testJsonUsesArrayFormat(): void
    {
        $record = $this->createRecord();
        $json = json_encode($record);
        $expected = json_encode($record->toArray());

        $this->assertSame($expected, $json);
    }

    /**
     * @param array<mixed> $data
     */
    #[DataProvider('provideInvalidDataReturnsNullCases')]
    public function testInvalidDataReturnsNull(array $data): void
    {
        $record = RunRecord::fromArray($data);

        $this->assertNull($record);
    }

    public static function provideInvalidDataReturnsNullCases(): Generator
    {
        $valid = [
            'id' => 'abc',
            'scheduleName' => 'default',
            'taskId' => '123',
            'source' => 'manual',
            'status' => 'success',
            'startedAt' => '2026-06-15T12:00:00+00:00'
        ];

        yield 'empty' => [[]];
        yield 'unknown source' => [['source' => 'cron'] + $valid];
        yield 'unknown status' => [['status' => 'done'] + $valid];
        yield 'invalid date' => [['startedAt' => 'yesterday-ish'] + $valid];
        yield 'missing id' => [['id' => null] + $valid];
    }

    private function createRecord(): RunRecord
    {
        return new RunRecord(
            id: 'run-1',
            scheduleName: 'default',
            taskId: 'task',
            source: RunSource::Scheduler,
            status: RunStatus::Running,
            startedAt: new DateTimeImmutable('2026-06-15 12:00:00'),
            scheduledAt: new DateTimeImmutable('2026-06-15 11:59:00'),
            messageClass: 'App\\Message\\Report',
            transport: 'scheduler_default'
        );
    }
}
