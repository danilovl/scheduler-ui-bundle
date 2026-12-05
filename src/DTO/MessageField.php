<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\DTO;

final readonly class MessageField
{
    public function __construct(
        public string $name,
        public string $value,
        public string $type
    ) {}
}
