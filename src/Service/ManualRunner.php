<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Service;

use Danilovl\SchedulerUiBundle\DTO\RunRecord;
use Danilovl\SchedulerUiBundle\Enum\{
    RunMode,
    RunSource,
    RunStatus
};
use Danilovl\SchedulerUiBundle\Exception\TaskNotFoundException;
use Danilovl\SchedulerUiBundle\Messenger\ManualRunStamp;
use Danilovl\SchedulerUiBundle\Util\MessageDescriber;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\{
    Envelope,
    MessageBusInterface
};
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\Message\RedispatchMessage;
use Symfony\Component\Messenger\Stamp\{
    ReceivedStamp,
    SentStamp,
    TrustStamp
};
use Symfony\Component\Scheduler\Generator\MessageContext;
use Symfony\Component\Scheduler\Messenger\ScheduledStamp;
use Throwable;

final readonly class ManualRunner
{
    public function __construct(
        private ScheduleRegistry $scheduleRegistry,
        private RunHistoryStorage $runHistoryStorage,
        private ConfigurationProvider $configurationProvider,
        private MessageBusInterface $messageBus,
        private ClockInterface $clock
    ) {}

    public static function generateId(): string
    {
        $bytes = random_bytes(8);

        return bin2hex($bytes);
    }

    /**
     * @return list<RunRecord>
     */
    public function run(
        string $scheduleName,
        string $taskId,
        ?RunMode $runMode = null
    ): array {
        $recurringMessage = $this->scheduleRegistry->findRecurringMessage($scheduleName, $taskId);
        if ($recurringMessage === null) {
            throw TaskNotFoundException::create($scheduleName, $taskId);
        }

        $runMode ??= $this->configurationProvider->runMode;
        $now = $this->clock->now();

        $context = new MessageContext($scheduleName, $taskId, $recurringMessage->getTrigger(), $now);
        $messages = $recurringMessage->getMessages($context);

        $records = [];
        foreach ($messages as $message) {
            $records[] = $runMode === RunMode::Sync ?
                $this->runSync($context, $message) :
                $this->runAsync($context, $message);
        }

        return $records;
    }

    private function runSync(MessageContext $context, object $message): RunRecord
    {
        $record = $this->createRecord($context, $message);
        $transport = ScheduleOverviewProvider::transportName($context->name);

        if ($message instanceof RedispatchMessage) {
            $transportNames = (array) $message->transportNames;
            $transport = $transportNames[0] ?? $transport;
            $message = $message->envelope;
        }

        $stamps = [
            new ScheduledStamp($context),
            new ManualRunStamp($record->id, $context->name, $context->id),
            new ReceivedStamp($transport)
        ];

        if (class_exists(TrustStamp::class)) {
            $stamps[] = TrustStamp::trusted();
        }

        $envelope = Envelope::wrap($message, $stamps);

        $record = $record->withTransport($transport);

        try {
            $this->messageBus->dispatch($envelope);
            $now = $this->clock->now();
            $record = $record->finish(RunStatus::Success, $now);
        } catch (Throwable $exception) {
            $now = $this->clock->now();
            $errorMessage = $this->resolveErrorMessage($exception);
            $record = $record->finish(RunStatus::Failed, $now, $errorMessage);
        }

        $this->runHistoryStorage->save($record);

        return $record;
    }

    private function runAsync(MessageContext $context, object $message): RunRecord
    {
        $record = $this->createRecord($context, $message);
        $stamp = new ManualRunStamp($record->id, $context->name, $context->id);
        $envelope = Envelope::wrap($message, [$stamp]);

        try {
            $result = $this->messageBus->dispatch($envelope);
            $sentStamps = $result->all(SentStamp::class);
            $now = $this->clock->now();

            if (count($sentStamps) > 0) {
                $transports = [];
                foreach ($sentStamps as $sentStamp) {
                    $transports[] = $sentStamp->getSenderAlias() ?? $sentStamp->getSenderClass();
                }

                $transport = implode(', ', $transports);
                $record = new RunRecord(
                    id: $record->id,
                    scheduleName: $record->scheduleName,
                    taskId: $record->taskId,
                    source: $record->source,
                    status: RunStatus::Queued,
                    startedAt: $record->startedAt,
                    messageClass: $record->messageClass,
                    transport: $transport
                );
            } else {
                $record = $record->finish(RunStatus::Success, $now);
            }
        } catch (Throwable $exception) {
            $now = $this->clock->now();
            $errorMessage = $this->resolveErrorMessage($exception);
            $record = $record->finish(RunStatus::Failed, $now, $errorMessage);
        }

        $this->runHistoryStorage->save($record);

        return $record;
    }

    private function createRecord(MessageContext $context, object $message): RunRecord
    {
        $startedAt = $this->clock->now();
        $innerMessage = MessageDescriber::unwrap($message);

        return new RunRecord(
            id: self::generateId(),
            scheduleName: $context->name,
            taskId: $context->id,
            source: RunSource::Manual,
            status: RunStatus::Running,
            startedAt: $startedAt,
            messageClass: $innerMessage::class
        );
    }

    private function resolveErrorMessage(Throwable $exception): string
    {
        if ($exception instanceof HandlerFailedException) {
            $wrappedExceptions = $exception->getWrappedExceptions();
            $first = array_first($wrappedExceptions);

            if ($first !== null) {
                $exception = $first;
            }
        }

        $class = $exception::class;
        $message = $exception->getMessage();

        return sprintf('%s: %s', $class, $message);
    }
}
