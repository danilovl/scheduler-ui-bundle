<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\DTO;

use DateTimeImmutable;
use Throwable;

final readonly class WorkerHeartbeat
{
    public function __construct(
        public string $transport,
        public DateTimeImmutable $startedAt,
        public DateTimeImmutable $lastSeenAt,
        public bool $stopped = false,
        public ?int $pid = null
    ) {}

    public function touch(DateTimeImmutable $lastSeenAt, bool $stopped = false): self
    {
        return new self(
            transport: $this->transport,
            startedAt: $this->startedAt,
            lastSeenAt: $lastSeenAt,
            stopped: $stopped,
            pid: $this->pid
        );
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): ?self
    {
        $transport = $data['transport'] ?? null;
        $startedAt = $data['startedAt'] ?? null;
        $lastSeenAt = $data['lastSeenAt'] ?? null;
        $pid = $data['pid'] ?? null;

        if (!is_string($transport) || !is_string($startedAt) || !is_string($lastSeenAt)) {
            return null;
        }

        try {
            return new self(
                transport: $transport,
                startedAt: new DateTimeImmutable($startedAt),
                lastSeenAt: new DateTimeImmutable($lastSeenAt),
                stopped: ($data['stopped'] ?? false) === true,
                pid: is_int($pid) ? $pid : null
            );
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array<string, string|bool|int|null>
     */
    public function toArray(): array
    {
        return [
            'transport' => $this->transport,
            'startedAt' => RunRecord::formatDate($this->startedAt),
            'lastSeenAt' => RunRecord::formatDate($this->lastSeenAt),
            'stopped' => $this->stopped,
            'pid' => $this->pid
        ];
    }
}
