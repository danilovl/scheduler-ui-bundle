<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Enum;

enum RunStatus: string
{
    case Running = 'running';
    case Queued = 'queued';
    case Success = 'success';
    case Failed = 'failed';
    case Skipped = 'skipped';

    public function isFinished(): bool
    {
        return $this === self::Success || $this === self::Failed || $this === self::Skipped;
    }
}
