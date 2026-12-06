<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Enum;

enum TaskState: string
{
    case Ok = 'ok';
    case Failed = 'failed';
    case Running = 'running';
    case Stalled = 'stalled';
    case Queued = 'queued';
    case Overdue = 'overdue';
    case Never = 'never';
    case Finished = 'finished';
    case Error = 'error';
    case Paused = 'paused';
}
