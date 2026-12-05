<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Service;

use Danilovl\SchedulerUiBundle\DTO\TaskPause;
use Psr\Cache\CacheItemPoolInterface;

final readonly class TaskPauseStorage
{
    private const string KEY_PREFIX = 'danilovl_scheduler_ui.pause.';

    public function __construct(private CacheItemPoolInterface $cache) {}

    public function get(string $scheduleName, string $taskId): ?TaskPause
    {
        $key = $this->getKey($scheduleName, $taskId);
        $item = $this->cache->getItem($key);
        $value = $item->get();

        return is_array($value) ? TaskPause::fromArray($value) : null;
    }

    public function isPaused(string $scheduleName, string $taskId): bool
    {
        $pause = $this->get($scheduleName, $taskId);

        return $pause !== null;
    }

    public function save(TaskPause $pause): void
    {
        $key = $this->getKey($pause->scheduleName, $pause->taskId);
        $item = $this->cache->getItem($key);
        $item->set($pause->toArray());

        $this->cache->save($item);
    }

    public function remove(string $scheduleName, string $taskId): void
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
