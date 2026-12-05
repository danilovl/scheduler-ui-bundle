<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Enum;

enum WorkerState: string
{
    case Running = 'running';
    case Stopped = 'stopped';
    case Stale = 'stale';
    case Unknown = 'unknown';
}
