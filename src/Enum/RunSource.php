<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Enum;

enum RunSource: string
{
    case Scheduler = 'scheduler';
    case Manual = 'manual';
}
