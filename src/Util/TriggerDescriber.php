<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Util;

use Danilovl\SchedulerUiBundle\DTO\TriggerView;
use Danilovl\SchedulerUiBundle\Enum\TriggerType;
use ReflectionProperty;
use Symfony\Component\Scheduler\Trigger\{
    AbstractDecoratedTrigger,
    CallbackTrigger,
    CronExpressionTrigger,
    JitterTrigger,
    PeriodicalTrigger,
    TriggerInterface
};
use Throwable;

final class TriggerDescriber
{
    public static function describe(TriggerInterface $trigger): TriggerView
    {
        $inner = $trigger instanceof AbstractDecoratedTrigger ? $trigger->inner() : $trigger;

        $decorators = [];
        $jitterSeconds = null;

        if ($trigger instanceof AbstractDecoratedTrigger) {
            foreach ($trigger->decorators() as $decorator) {
                $decorators[] = ClassNameHelper::short($decorator::class);

                if ($decorator instanceof JitterTrigger) {
                    $jitter = self::readProperty($decorator, JitterTrigger::class, 'maxSeconds');
                    $jitterSeconds = is_int($jitter) ? $jitter : null;
                }
            }
        }

        $type = match (true) {
            $inner instanceof CronExpressionTrigger => TriggerType::Cron,
            $inner instanceof PeriodicalTrigger => TriggerType::Periodic,
            $inner instanceof CallbackTrigger => TriggerType::Callback,
            default => TriggerType::Custom
        };

        $expression = null;
        $timezone = null;
        $intervalSeconds = null;

        if ($inner instanceof CronExpressionTrigger) {
            $expression = (string) $inner;
            $value = self::readProperty($inner, CronExpressionTrigger::class, 'timezone');
            $timezone = is_string($value) ? $value : null;
        }

        if ($inner instanceof PeriodicalTrigger) {
            $value = self::readProperty($inner, PeriodicalTrigger::class, 'intervalInSeconds');
            $intervalSeconds = is_float($value) && $value > 0 ? $value : null;
        }

        return new TriggerView(
            type: $type,
            class: $inner::class,
            description: self::toString($trigger),
            expression: $expression,
            intervalSeconds: $intervalSeconds,
            jitterSeconds: $jitterSeconds,
            timezone: $timezone,
            decorators: $decorators
        );
    }

    /**
     * @param class-string $class
     */
    private static function readProperty(
        object $object,
        string $class,
        string $property
    ): mixed {
        if (!property_exists($class, $property)) {
            return null;
        }

        try {
            $reflectionProperty = new ReflectionProperty($class, $property);

            $isInitialized = $reflectionProperty->isInitialized($object);
            if (!$isInitialized) {
                return null;
            }

            return $reflectionProperty->getValue($object);
        } catch (Throwable) {
            return null;
        }
    }

    private static function toString(TriggerInterface $trigger): string
    {
        try {
            return (string) $trigger;
        } catch (Throwable) {
            return ClassNameHelper::short($trigger::class);
        }
    }
}
