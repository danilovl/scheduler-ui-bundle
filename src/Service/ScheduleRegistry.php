<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Service;

use Psr\Container\ContainerInterface;
use Symfony\Component\Scheduler\{
    RecurringMessage,
    Schedule,
    ScheduleProviderInterface
};

final readonly class ScheduleRegistry
{
    /**
     * @param list<string> $names
     */
    public function __construct(
        private ContainerInterface $providers,
        private array $names
    ) {}

    /**
     * @return list<string>
     */
    public function getNames(): array
    {
        return $this->names;
    }

    public function has(string $name): bool
    {
        return in_array($name, $this->names, true);
    }

    public function getProvider(string $name): ?ScheduleProviderInterface
    {
        $hasSchedule = $this->has($name);
        if (!$hasSchedule) {
            return null;
        }

        $provider = $this->providers->get($name);

        return $provider instanceof ScheduleProviderInterface ? $provider : null;
    }

    public function getSchedule(string $name): ?Schedule
    {
        return $this->getProvider($name)?->getSchedule();
    }

    public function findRecurringMessage(string $scheduleName, string $taskId): ?RecurringMessage
    {
        $schedule = $this->getSchedule($scheduleName);
        if ($schedule === null) {
            return null;
        }

        $recurringMessages = $schedule->getRecurringMessages();

        return array_find(
            $recurringMessages,
            static fn (RecurringMessage $recurringMessage): bool => $recurringMessage->getId() === $taskId
        );
    }
}
