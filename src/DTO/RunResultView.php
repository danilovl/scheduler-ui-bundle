<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\DTO;

final readonly class RunResultView
{
    /**
     * @param list<RunRecord> $records
     */
    public function __construct(
        public bool $success,
        public array $records
    ) {}
}
