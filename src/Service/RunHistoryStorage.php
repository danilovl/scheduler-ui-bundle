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

    public function save(RunRecord $record): void
    {
        $records = $this->list($record->scheduleName, $record->taskId);
        $records = array_filter($records, static fn (RunRecord $item): bool => $item->id !== $record->id);
        array_unshift($records, $record);

        usort($records, static fn (RunRecord $a, RunRecord $b): int => $b->startedAt <=> $a->startedAt);
        $records = array_slice($records, 0, $this->configurationProvider->historySize);

        $rows = array_map(static fn (RunRecord $item): array => $item->toArray(), $records);

        $key = $this->getKey($record->scheduleName, $record->taskId);
        $item = $this->cache->getItem($key);
        $item->set($rows);

        $this->cache->save($item);
    }

    public function clear(string $scheduleName, string $taskId): void
    {
        $key = $this->getKey($scheduleName, $taskId);

        $this->cache->deleteItem($key);
    }

    private function getKey(string $scheduleName, string $taskId): string
    {
        $value = $scheduleName . '|' . $taskId;
        $hash = hash('xxh128', $value);

        return self::KEY_PREFIX . $hash;
    }
}
