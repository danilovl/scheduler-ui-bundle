<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\DTO;

use Danilovl\SchedulerUiBundle\Enum\{
    RunSource,
    RunStatus
};
use DateTimeImmutable;
use DateTimeInterface;
use JsonSerializable;
use Throwable;

final readonly class RunRecord implements JsonSerializable
{
    public const string DATE_FORMAT = 'Y-m-d\TH:i:s.vP';

    public function __construct(
        public string $id,
        public string $scheduleName,
        public string $taskId,
        public RunSource $source,
        public RunStatus $status,
        public DateTimeImmutable $startedAt,
        public ?DateTimeImmutable $finishedAt = null,
        public ?float $durationMs = null,
        public ?DateTimeImmutable $scheduledAt = null,
        public ?string $messageClass = null,
        public ?string $transport = null,
        public ?string $error = null,
        public ?int $pid = null
    ) {}

    public function finish(
        RunStatus $status,
        DateTimeImmutable $finishedAt,
        ?string $error = null
    ): self {
        $started = (float) $this->startedAt->format('U.u');
        $finished = (float) $finishedAt->format('U.u');
        $durationMs = round(max(0.0, $finished - $started) * 1_000, 2);

        return new self(
            id: $this->id,
            scheduleName: $this->scheduleName,
            taskId: $this->taskId,
            source: $this->source,
            status: $status,
            startedAt: $this->startedAt,
            finishedAt: $finishedAt,
            durationMs: $durationMs,
            scheduledAt: $this->scheduledAt,
            messageClass: $this->messageClass,
            transport: $this->transport,
            error: $error,
            pid: $this->pid
        );
    }

    public function interrupt(DateTimeImmutable $finishedAt, string $error): self
    {
        return new self(
            id: $this->id,
            scheduleName: $this->scheduleName,
            taskId: $this->taskId,
            source: $this->source,
            status: RunStatus::Interrupted,
            startedAt: $this->startedAt,
            finishedAt: $finishedAt,
            scheduledAt: $this->scheduledAt,
            messageClass: $this->messageClass,
            transport: $this->transport,
            error: $error,
            pid: $this->pid
        );
    }

    public function withTransport(?string $transport): self
    {
        return new self(
            id: $this->id,
            scheduleName: $this->scheduleName,
            taskId: $this->taskId,
            source: $this->source,
            status: $this->status,
            startedAt: $this->startedAt,
            finishedAt: $this->finishedAt,
            durationMs: $this->durationMs,
            scheduledAt: $this->scheduledAt,
            messageClass: $this->messageClass,
            transport: $transport,
            error: $this->error,
            pid: $this->pid
        );
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): ?self
    {
        $id = $data['id'] ?? null;
        $scheduleName = $data['scheduleName'] ?? null;
        $taskId = $data['taskId'] ?? null;
        $source = $data['source'] ?? null;
        $status = $data['status'] ?? null;

        if (!is_string($id) || !is_string($scheduleName) || !is_string($taskId) || !is_string($source) || !is_string($status)) {
            return null;
        }

        $runSource = RunSource::tryFrom($source);
        $runStatus = RunStatus::tryFrom($status);
        $startedAt = self::parseDate($data['startedAt'] ?? null);

        if ($runSource === null || $runStatus === null || $startedAt === null) {
            return null;
        }

        $durationMs = $data['durationMs'] ?? null;
        $messageClass = $data['messageClass'] ?? null;
        $transport = $data['transport'] ?? null;
        $error = $data['error'] ?? null;
        $pid = $data['pid'] ?? null;

        return new self(
            id: $id,
            scheduleName: $scheduleName,
            taskId: $taskId,
            source: $runSource,
            status: $runStatus,
            startedAt: $startedAt,
            finishedAt: self::parseDate($data['finishedAt'] ?? null),
            durationMs: is_int($durationMs) || is_float($durationMs) ? (float) $durationMs : null,
            scheduledAt: self::parseDate($data['scheduledAt'] ?? null),
            messageClass: is_string($messageClass) ? $messageClass : null,
            transport: is_string($transport) ? $transport : null,
            error: is_string($error) ? $error : null,
            pid: is_int($pid) ? $pid : null
        );
    }

    /**
     * @return array<string, string|float|int|null>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'scheduleName' => $this->scheduleName,
            'taskId' => $this->taskId,
            'source' => $this->source->value,
            'status' => $this->status->value,
            'startedAt' => self::formatDate($this->startedAt),
            'finishedAt' => self::formatDate($this->finishedAt),
            'durationMs' => $this->durationMs,
            'scheduledAt' => self::formatDate($this->scheduledAt),
            'messageClass' => $this->messageClass,
            'transport' => $this->transport,
            'error' => $this->error,
            'pid' => $this->pid
        ];
    }

    /**
     * @return array<string, string|float|int|null>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public static function formatDate(?DateTimeInterface $date): ?string
    {
        return $date?->format(self::DATE_FORMAT);
    }

    private static function parseDate(mixed $value): ?DateTimeImmutable
    {
        if (!is_string($value) || $value === '') {
            return null;
        }

        try {
            return new DateTimeImmutable($value);
        } catch (Throwable) {
            return null;
        }
    }
}
