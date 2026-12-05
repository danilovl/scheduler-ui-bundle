<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\DTO;

final readonly class MessageView
{
    /**
     * @param list<MessageField> $fields
     * @param list<string> $stamps
     * @param list<string> $redispatchTransports
     */
    public function __construct(
        public string $class,
        public string $shortClass,
        public ?string $description,
        public array $fields = [],
        public array $stamps = [],
        public array $redispatchTransports = []
    ) {}
}
