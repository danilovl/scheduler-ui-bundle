<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Service;

use Danilovl\SchedulerUiBundle\DTO\RunRecord;
use Danilovl\SchedulerUiBundle\Enum\RunSource;
use Psr\Cache\CacheItemPoolInterface;

final readonly class RunHistoryStorage
{
    private const string KEY_PREFIX = 'danilovl_scheduler_ui.history.';

    public function __construct(
        private CacheItemPoolInterface $cache,
        private ConfigurationProvider $configurationProvider
    ) {}

    /**
     * @return list<RunRecord>
     */
    public function list(string $scheduleName, string $taskId): array
    {
        $key = $this->getKey($scheduleName, $taskId);
        $item = $this->cache->getItem($key);
        $value = $item->get();

        if (!is_array($value)) {
            return [];
        }

        $records = [];
        foreach ($value as $row) {
            if (!is_array($row)) {
                continue;
            }

            $record = RunRecord::fromArray($row);
            if ($record !== null) {
                $records[] = $record;
            }
        }

        return $records;
    }

    public function last(string $scheduleName, string $taskId): ?RunRecord
    {
        $records = $this->list($scheduleName, $taskId);

        return $records[0] ?? null;
    }

    public function lastScheduled(string $scheduleName, string $taskId): ?RunRecord
    {
        $records = $this->list($scheduleName, $taskId);

        return array_find(
            $records,
            static fn (RunRecord $record): bool => $record->source === RunSource::Scheduler
        );
    }

    public function find(
        string $scheduleName,
        string $taskId,
        string $runId
    ): ?RunRecord {
        $records = $this->list($scheduleName, $taskId);

        return array_find($records, static fn (RunRecord $record): bool => $record->id === $runId);
    }

    public function remove(
        string $scheduleName,
        string $taskId,
        string $runId
    ): bool {
        $records = $this->list($scheduleName, $taskId);
        $remaining = array_filter($records, static fn (RunRecord $record): bool => $record->id !== $runId);

        $remainingCount = count($remaining);
        $recordsCount = count($records);

        if ($remainingCount === $recordsCount) {
            return false;
        }

        $this->store($scheduleName, $taskId, $remaining);

        return true;
    }

    public function save(RunRecord $record): void
    {
        $records = $this->list($record->scheduleName, $record->taskId);
        $records = array_filter($records, static fn (RunRecord $item): bool => $item->id !== $record->id);
        array_unshift($records, $record);

        usort($records, static fn (RunRecord $a, RunRecord $b): int => $b->startedAt <=> $a->startedAt);
        $records = array_slice($records, 0, $this->configurationProvider->historySize);

        $this->store($record->scheduleName, $record->taskId, $records);
    }

    public function clear(string $scheduleName, string $taskId): void
    {
        $key = $this->getKey($scheduleName, $taskId);

        $this->cache->deleteItem($key);
    }

    /**
     * @param array<RunRecord> $records
     */
    private function store(
        string $scheduleName,
        string $taskId,
        array $records
    ): void {
        $rows = array_map(static fn (RunRecord $item): array => $item->toArray(), $records);
        $rows = array_values($rows);

        $key = $this->getKey($scheduleName, $taskId);
        $item = $this->cache->getItem($key);
        $item->set($rows);

        $this->cache->save($item);
    }

    private function getKey(string $scheduleName, string $taskId): string
    {
        $value = $scheduleName . '|' . $taskId;
        $hash = hash('xxh128', $value);

        return self::KEY_PREFIX . $hash;
    }
}
