<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Suite\Unit\Util;

use Danilovl\SchedulerUiBundle\Enum\RunStatus;
use Danilovl\SchedulerUiBundle\Tests\Support\Mock\Message\ReportMessage;
use Danilovl\SchedulerUiBundle\Util\MessageDescriber;
use DateTimeImmutable;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Message\RedispatchMessage;
use Symfony\Component\Messenger\Stamp\DelayStamp;

class MessageDescriberTest extends TestCase
{
    public function testDescribesFields(): void
    {
        $message = new ReportMessage('weekly', 7);

        $view = MessageDescriber::describe($message);

        $this->assertSame(ReportMessage::class, $view->class);
        $this->assertSame('ReportMessage', $view->shortClass);
        $this->assertCount(2, $view->fields);
        $this->assertSame('name', $view->fields[0]->name);
        $this->assertSame('"weekly"', $view->fields[0]->value);
        $this->assertSame('7', $view->fields[1]->value);
        $this->assertSame('int', $view->fields[1]->type);
    }

    public function testUnwrapsEnvelopeAndRedispatch(): void
    {
        $message = new ReportMessage('weekly', 7);
        $envelope = new Envelope($message, [new DelayStamp(1_000)]);
        $redispatch = new RedispatchMessage($envelope, ['async', 'audit']);

        $view = MessageDescriber::describe($redispatch);
        $unwrapped = MessageDescriber::unwrap($redispatch);

        $this->assertSame(ReportMessage::class, $view->class);
        $this->assertSame(['DelayStamp'], $view->stamps);
        $this->assertSame(['async', 'audit'], $view->redispatchTransports);
        $this->assertSame($message, $unwrapped);
    }

    #[DataProvider('provideFormatValueCases')]
    public function testFormatValue(mixed $value, string $expected): void
    {
        $formatted = MessageDescriber::formatValue($value);

        $this->assertSame($expected, $formatted);
    }

    public function testLongValueIsTruncated(): void
    {
        $value = str_repeat('a', 500);

        $formatted = MessageDescriber::formatValue($value);

        $this->assertSame(120, mb_strlen($formatted));
        $this->assertStringEndsWith('…', $formatted);
    }

    public static function provideFormatValueCases(): Generator
    {
        yield 'null' => [null, 'null'];
        yield 'true' => [true, 'true'];
        yield 'false' => [false, 'false'];
        yield 'int' => [42, '42'];
        yield 'float' => [1.5, '1.5'];
        yield 'string' => ['abc', '"abc"'];
        yield 'scalar list' => [
            [1, 'two'],
            '[1,"two"]'
        ];
        yield 'map' => [
            ['a' => 1, 'b' => 2],
            'array(2)'
        ];
        yield 'nested list' => [
            [
                [1],
                [2]
            ],
            'array(2)'
        ];
        yield 'enum' => [RunStatus::Success, 'RunStatus::Success'];
        yield 'date' => [
            new DateTimeImmutable('2026-06-15 12:00:00'),
            '2026-06-15T12:00:00+00:00'
        ];
        yield 'object' => [
            new stdClass,
            'stdClass'
        ];
    }
}
