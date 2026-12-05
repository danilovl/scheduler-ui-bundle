<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\DTO;

use DateTimeImmutable;
use Throwable;

final readonly class TaskPause
{
    public function __construct(
        public string $scheduleName,
        public string $taskId,
        public DateTimeImmutable $pausedAt
    ) {}

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): ?self
    {
        $scheduleName = $data['scheduleName'] ?? null;
        $taskId = $data['taskId'] ?? null;
        $pausedAt = $data['pausedAt'] ?? null;

        if (!is_string($scheduleName) || !is_string($taskId) || !is_string($pausedAt)) {
            return null;
        }

        try {
            $pausedAtDate = new DateTimeImmutable($pausedAt);
        } catch (Throwable) {
            return null;
        }

        return new self(
            scheduleName: $scheduleName,
            taskId: $taskId,
            pausedAt: $pausedAtDate
        );
    }

    /**
     * @return array<string, string|null>
     */
    public function toArray(): array
    {
        return [
            'scheduleName' => $this->scheduleName,
            'taskId' => $this->taskId,
            'pausedAt' => RunRecord::formatDate($this->pausedAt)
        ];
    }
}
