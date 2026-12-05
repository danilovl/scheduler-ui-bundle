<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Enum;

enum RunMode: string
{
    case Sync = 'sync';
    case Async = 'async';
}
