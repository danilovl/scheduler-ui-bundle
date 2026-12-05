<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Command;

use Danilovl\SchedulerUiBundle\DTO\{
    ScheduleView,
    TaskView
};
use Danilovl\SchedulerUiBundle\Service\ScheduleOverviewProvider;
use DateTimeImmutable;
use Symfony\Component\Console\Attribute\{
    AsCommand,
    Option
};
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'danilovl:scheduler-ui:list',
    description: 'Lists scheduled tasks with their trigger, next run and last run.'
)]
final readonly class ListCommand
{
    private const string DATE_FORMAT = 'Y-m-d H:i:s';

    public function __construct(private ScheduleOverviewProvider $scheduleOverviewProvider) {}

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Show only this schedule.', shortcut: 's')]
        ?string $schedule = null
    ): int {
        $overview = $this->scheduleOverviewProvider->getOverview();
        $schedules = $overview->schedules;

        if ($schedule !== null) {
            $schedules = array_filter($schedules, static fn (ScheduleView $view): bool => $view->name === $schedule);
        }

        if (count($schedules) === 0) {
            $io->warning('No schedules found.');

            return Command::SUCCESS;
        }

        foreach ($schedules as $scheduleView) {
            $title = sprintf('%s (%s, worker: %s)', $scheduleView->name, $scheduleView->transport, $scheduleView->worker->state->value);
            $io->section($title);

            if ($scheduleView->error !== null) {
                $io->error($scheduleView->error);

                continue;
            }

            $rows = array_map($this->createRow(...), $scheduleView->tasks);
            $io->table(['Id', 'Task', 'Trigger', 'State', 'Next run', 'Last run'], $rows);
        }

        return Command::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function createRow(TaskView $task): array
    {
        $lastRun = '-';

        if ($task->lastRun !== null) {
            $startedAt = $task->lastRun->startedAt->format(self::DATE_FORMAT);
            $lastRun = sprintf('%s (%s)', $startedAt, $task->lastRun->status->value);
        }

        return [
            $task->id,
            $task->title,
            $task->trigger->description,
            $task->state->value,
            $this->formatDate($task->nextRunAt),
            $lastRun
        ];
    }

    private function formatDate(?string $date): string
    {
        if ($date === null) {
            return '-';
        }

        $dateTime = new DateTimeImmutable($date);

        return $dateTime->format(self::DATE_FORMAT);
    }
}
