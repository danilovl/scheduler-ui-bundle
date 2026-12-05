<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\DTO;

use Danilovl\SchedulerUiBundle\Enum\TriggerType;

final readonly class TriggerView
{
    /**
     * @param list<string> $decorators
     */
    public function __construct(
        public TriggerType $type,
        public string $class,
        public string $description,
        public ?string $expression = null,
        public ?float $intervalSeconds = null,
        public ?int $jitterSeconds = null,
        public ?string $timezone = null,
        public array $decorators = []
    ) {}
}
