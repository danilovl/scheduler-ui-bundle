<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Enum;

enum TriggerType: string
{
    case Cron = 'cron';
    case Periodic = 'periodic';
    case Callback = 'callback';
    case Custom = 'custom';
}
