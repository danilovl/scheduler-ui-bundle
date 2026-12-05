<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Service;

use Danilovl\SchedulerUiBundle\DTO\ConfigView;
use Danilovl\SchedulerUiBundle\Enum\RunMode;

final readonly class ConfigurationProvider
{
    public function __construct(
        public ?string $requiredRole = 'ROLE_ADMIN',
        public int $historySize = 20,
        public bool $allowManualRun = true,
        public bool $allowPause = true,
        public RunMode $runMode = RunMode::Sync,
        public int $refreshInterval = 30,
        public int $nextRunsCount = 5,
        public int $overdueTolerance = 60,
        public int $workerTimeout = 120
    ) {}

    public function toView(): ConfigView
    {
        return new ConfigView(
            allowManualRun: $this->allowManualRun,
            allowPause: $this->allowPause,
            runMode: $this->runMode,
            refreshInterval: $this->refreshInterval,
            historySize: $this->historySize,
            nextRunsCount: $this->nextRunsCount,
            overdueTolerance: $this->overdueTolerance
        );
    }
}
