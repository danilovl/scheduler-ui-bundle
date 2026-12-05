<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\DTO;

use Danilovl\SchedulerUiBundle\Enum\RunMode;

final readonly class ConfigView
{
    public function __construct(
        public bool $allowManualRun,
        public bool $allowPause,
        public RunMode $runMode,
        public int $refreshInterval,
        public int $historySize,
        public int $nextRunsCount,
        public int $overdueTolerance
    ) {}
}
