<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Util;

use BackedEnum;
use Danilovl\SchedulerUiBundle\DTO\{
    MessageField,
    MessageView
};
use DateTimeInterface;
use ReflectionObject;
use Stringable;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Message\RedispatchMessage;
use Throwable;
use UnitEnum;

final class MessageDescriber
{
    private const int MAX_FIELDS = 12;

    private const int MAX_LENGTH = 120;

    public static function unwrap(object $message): object
    {
        while (true) {
            if ($message instanceof Envelope) {
                $message = $message->getMessage();

                continue;
            }

            if ($message instanceof RedispatchMessage) {
                $message = $message->envelope;

                continue;
            }

            return $message;
        }
    }

    public static function describe(object $message): MessageView
    {
        $stamps = [];
        $redispatchTransports = [];
        $current = $message;

        while ($current instanceof Envelope || $current instanceof RedispatchMessage) {
            if ($current instanceof Envelope) {
                $stampClasses = array_keys($current->all());
                foreach ($stampClasses as $stampClass) {
                    $stamps[] = ClassNameHelper::short($stampClass);
                }

                $current = $current->getMessage();

                continue;
            }

            $transportNames = (array) $current->transportNames;
            foreach ($transportNames as $transportName) {
                $redispatchTransports[] = $transportName;
            }

            $current = $current->envelope;
        }

        return new MessageView(
            class: $current::class,
            shortClass: ClassNameHelper::short($current::class),
            description: $current instanceof Stringable ? self::stringify($current) : null,
            fields: self::fields($current),
            stamps: $stamps,
            redispatchTransports: $redispatchTransports
        );
    }

    /**
     * @return list<MessageField>
     */
    public static function fields(object $message): array
    {
        $fields = [];
        $reflection = new ReflectionObject($message);

        foreach ($reflection->getProperties() as $property) {
            $isInitialized = $property->isInitialized($message);

            if ($property->isStatic() || !$isInitialized) {
                continue;
            }

            if (count($fields) >= self::MAX_FIELDS) {
                break;
            }

            $value = $property->getValue($message);
            $fields[] = new MessageField(
                name: $property->getName(),
                value: self::formatValue($value),
                type: get_debug_type($value)
            );
        }

        return $fields;
    }

    public static function formatValue(mixed $value): string
    {
        $formatted = match (true) {
            $value === null => 'null',
            is_bool($value) => $value ? 'true' : 'false',
            is_int($value), is_float($value) => (string) $value,
            is_string($value) => '"' . $value . '"',
            is_array($value) => self::formatArray($value),
            $value instanceof BackedEnum => ClassNameHelper::short($value::class) . '::' . $value->name,
            $value instanceof UnitEnum => ClassNameHelper::short($value::class) . '::' . $value->name,
            $value instanceof DateTimeInterface => $value->format(DateTimeInterface::ATOM),
            $value instanceof Stringable => self::stringify($value),
            is_object($value) => ClassNameHelper::short($value::class),
            default => get_debug_type($value)
        };

        return self::truncate($formatted);
    }

    /**
     * @param array<mixed> $value
     */
    private static function formatArray(array $value): string
    {
        $isScalarList = array_is_list($value) && count($value) <= 10;

        foreach ($value as $item) {
            if (!is_scalar($item) && $item !== null) {
                $isScalarList = false;

                break;
            }
        }

        if ($isScalarList) {
            $json = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if (is_string($json)) {
                return $json;
            }
        }

        $count = count($value);

        return sprintf('array(%d)', $count);
    }

    private static function stringify(Stringable $value): string
    {
        try {
            return (string) $value;
        } catch (Throwable) {
            return ClassNameHelper::short($value::class);
        }
    }

    private static function truncate(string $value): string
    {
        if (mb_strlen($value) <= self::MAX_LENGTH) {
            return $value;
        }

        $truncated = mb_substr($value, 0, self::MAX_LENGTH - 1);

        return $truncated . '…';
    }
}
