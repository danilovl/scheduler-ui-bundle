<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Suite\Integration\Command;

use Danilovl\SchedulerUiBundle\Tests\Support\TestCase\KernelTestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class ListCommandTest extends KernelTestCase
{
    private CommandTester $commandTester;

    protected function setUp(): void
    {
        $this->bootKernel();

        $this->assertNotNull($this->kernel);
        $application = new Application($this->kernel);
        $command = $application->find('danilovl:scheduler-ui:list');

        $this->commandTester = new CommandTester($command);
    }

    public function testListsTasks(): void
    {
        $statusCode = $this->commandTester->execute([]);
        $output = $this->commandTester->getDisplay();

        $this->assertSame(Command::SUCCESS, $statusCode);
        $this->assertStringContainsString('scheduler_test', $output);
        $this->assertStringContainsString('ReportMessage', $output);
        $this->assertStringContainsString('0 3 * * *', $output);
        $this->assertStringContainsString('2026-06-16 03:00:00', $output);
        $this->assertStringContainsString('ServiceCallMessage', $output);
    }

    public function testFiltersBySchedule(): void
    {
        $this->commandTester->execute(['--schedule' => 'reports']);
        $output = $this->commandTester->getDisplay();

        $this->assertStringContainsString('AsyncMessage', $output);
        $this->assertStringNotContainsString('ReportMessage', $output);
    }

    public function testUnknownScheduleWarns(): void
    {
        $this->commandTester->execute(['--schedule' => 'missing']);
        $output = $this->commandTester->getDisplay();

        $this->assertStringContainsString('No schedules found', $output);
    }
}
