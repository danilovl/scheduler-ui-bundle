<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Service;

use Danilovl\SchedulerUiBundle\DTO\WorkerHeartbeat;
use Psr\Cache\CacheItemPoolInterface;

final readonly class WorkerHeartbeatStorage
{
    private const string KEY_PREFIX = 'danilovl_scheduler_ui.worker.';

    public function __construct(private CacheItemPoolInterface $cache) {}

    public function get(string $transport): ?WorkerHeartbeat
    {
        $key = $this->getKey($transport);
        $item = $this->cache->getItem($key);
        $value = $item->get();

        return is_array($value) ? WorkerHeartbeat::fromArray($value) : null;
    }

    public function save(WorkerHeartbeat $heartbeat): void
    {
        $key = $this->getKey($heartbeat->transport);
        $item = $this->cache->getItem($key);
        $item->set($heartbeat->toArray());

        $this->cache->save($item);
    }

    private function getKey(string $transport): string
    {
        $hash = hash('xxh128', $transport);

        return self::KEY_PREFIX . $hash;
    }
}
