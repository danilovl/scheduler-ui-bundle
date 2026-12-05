<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Suite\Integration\Api;

use Danilovl\SchedulerUiBundle\Tests\Support\TestCase\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class SchedulesApiTest extends WebTestCase
{
    protected function setUp(): void
    {
        $this->bootClient();
    }

    public function testListsAllSchedules(): void
    {
        $url = self::API_PREFIX . '/schedules';
        $data = $this->requestJson('GET', $url);
        $schedules = $data['schedules'] ?? [];
        $this->assertIsArray($schedules);

        $names = array_column($schedules, 'name');

        $this->assertSame(Response::HTTP_OK, $this->getStatusCode());
        $this->assertSame(['default', 'reports', 'test'], $names);
        $this->assertSame('2026-06-15T12:00:00.000+00:00', $data['generatedAt']);
    }

    public function testScheduleOptions(): void
    {
        $url = self::API_PREFIX . '/schedules';
        $data = $this->requestJson('GET', $url);
        $schedules = $data['schedules'] ?? [];
        $this->assertIsArray($schedules);

        $schedule = $schedules[2];
        $this->assertIsArray($schedule);
        $this->assertIsArray($schedule['worker']);

        $this->assertSame('test', $schedule['name']);
        $this->assertSame('scheduler_test', $schedule['transport']);
        $this->assertTrue($schedule['stateful']);
        $this->assertTrue($schedule['processOnlyLastMissedRun']);
        $this->assertIsArray($schedule['tasks']);
        $this->assertCount(3, $schedule['tasks']);
        $this->assertSame('unknown', $schedule['worker']['state']);
        $this->assertSame('php bin/console messenger:consume scheduler_test', $schedule['worker']['command']);
    }

    public function testPeriodicTaskNextRuns(): void
    {
        $url = self::API_PREFIX . '/schedules';
        $data = $this->requestJson('GET', $url);
        $task = $this->findTask($data, 'test', 'ReportMessage');

        $this->assertIsArray($task['trigger']);
        $this->assertSame('periodic', $task['trigger']['type']);
        $this->assertEquals(300, $task['trigger']['intervalSeconds']);
        $this->assertSame('never', $task['state']);
        $this->assertSame('2026-06-15T12:05:00.000+00:00', $task['nextRunAt']);
        $this->assertIsArray($task['nextRuns']);
        $this->assertCount(5, $task['nextRuns']);
    }

    public function testCronTaskWithFields(): void
    {
        $url = self::API_PREFIX . '/schedules';
        $data = $this->requestJson('GET', $url);
        $task = $this->findTask($data, 'test', 'CleanupMessage');

        $this->assertIsArray($task['trigger']);
        $this->assertIsArray($task['messages']);
        $this->assertIsArray($task['messages'][0]);
        $this->assertIsArray($task['messages'][0]['fields']);

        $field = $task['messages'][0]['fields'][0];
        $this->assertIsArray($field);

        $this->assertSame('cron', $task['trigger']['type']);
        $this->assertSame('0 3 * * *', $task['trigger']['expression']);
        $this->assertSame('2026-06-16T03:00:00.000+00:00', $task['nextRunAt']);
        $this->assertSame('dryRun', $field['name']);
        $this->assertSame('false', $field['value']);
    }

    public function testJitterTaskDescription(): void
    {
        $url = self::API_PREFIX . '/schedules';
        $data = $this->requestJson('GET', $url);
        $task = $this->findTask($data, 'test', 'FailingMessage');

        $this->assertIsArray($task['trigger']);
        $this->assertSame(30, $task['trigger']['jitterSeconds']);
        $this->assertSame(['JitterTrigger'], $task['trigger']['decorators']);
    }

    public function testAttributeTaskIsListed(): void
    {
        $url = self::API_PREFIX . '/schedules';
        $data = $this->requestJson('GET', $url);
        $task = $this->findTask($data, 'default', 'ServiceCallMessage');

        $this->assertIsString($task['provider']);
        $this->assertStringContainsString('HeartbeatTask', $task['provider']);
    }

    public function testConfigEndpoint(): void
    {
        $url = self::API_PREFIX . '/config';
        $data = $this->requestJson('GET', $url);

        $this->assertSame(Response::HTTP_OK, $this->getStatusCode());
        $this->assertTrue($data['allowManualRun']);
        $this->assertSame('sync', $data['runMode']);
        $this->assertSame(30, $data['refreshInterval']);
        $this->assertSame(20, $data['historySize']);
    }

    public function testUnknownScheduleHistory(): void
    {
        $url = self::API_PREFIX . '/schedules/missing/tasks/abc/history';
        $data = $this->requestJson('GET', $url);

        $this->assertSame(Response::HTTP_NOT_FOUND, $this->getStatusCode());
        $this->assertSame('scheduleNotFound', $data['message']);
    }
}
