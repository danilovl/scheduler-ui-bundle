<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Suite\Integration\Api;

use Danilovl\SchedulerUiBundle\Tests\Support\Mock\Message\{
    AsyncMessage,
    ReportMessage
};
use Danilovl\SchedulerUiBundle\Tests\Support\Mock\Schedule\HeartbeatTask;
use Danilovl\SchedulerUiBundle\Tests\Support\Mock\Service\HandledMessageCollector;
use Danilovl\SchedulerUiBundle\Tests\Support\TestCase\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class RunTaskApiTest extends WebTestCase
{
    public function testRunNowHandlesMessage(): void
    {
        $this->bootClient();
        $taskId = $this->findTaskId('test', 'ReportMessage');
        $token = $this->fetchCsrfToken();

        $data = $this->requestJson('POST', $this->runUrl('test', $taskId), $token);
        $this->assertIsArray($data['records']);
        $record = $data['records'][0];
        $this->assertIsArray($record);

        $collector = $this->getService(HandledMessageCollector::class);

        $this->assertSame(Response::HTTP_OK, $this->getStatusCode());
        $this->assertTrue($data['success']);
        $this->assertSame('success', $record['status']);
        $this->assertSame('manual', $record['source']);
        $this->assertSame(ReportMessage::class, $record['messageClass']);
        $this->assertCount(1, $collector->messages);
        $this->assertInstanceOf(ReportMessage::class, $collector->messages[0]);
    }

    public function testRunIsStoredInHistory(): void
    {
        $this->bootClient();
        $taskId = $this->findTaskId('test', 'ReportMessage');
        $token = $this->fetchCsrfToken();

        $this->requestJson('POST', $this->runUrl('test', $taskId), $token);
        $url = self::API_PREFIX . '/schedules/test/tasks/' . $taskId . '/history';
        $history = $this->requestJson('GET', $url);
        $this->assertIsArray($history['items']);

        $url = self::API_PREFIX . '/schedules';
        $overview = $this->requestJson('GET', $url);
        $task = $this->findTask($overview, 'test', 'ReportMessage');
        $this->assertIsArray($task['lastRun']);

        $this->assertCount(1, $history['items']);
        $this->assertSame('ok', $task['state']);
        $this->assertSame('manual', $task['lastRun']['source']);
    }

    public function testFailedRunReportsError(): void
    {
        $this->bootClient();
        $taskId = $this->findTaskId('test', 'FailingMessage');
        $token = $this->fetchCsrfToken();

        $data = $this->requestJson('POST', $this->runUrl('test', $taskId), $token);
        $this->assertIsArray($data['records']);
        $record = $data['records'][0];
        $this->assertIsArray($record);
        $this->assertIsString($record['error']);

        $url = self::API_PREFIX . '/schedules';
        $overview = $this->requestJson('GET', $url);
        $task = $this->findTask($overview, 'test', 'FailingMessage');

        $this->assertFalse($data['success']);
        $this->assertSame('failed', $record['status']);
        $this->assertStringContainsString('Mail server is down', $record['error']);
        $this->assertSame('failed', $task['state']);
    }

    public function testRunServiceCallTask(): void
    {
        $this->bootClient();
        $taskId = $this->findTaskId('default', 'ServiceCallMessage');
        $token = $this->fetchCsrfToken();

        $data = $this->requestJson('POST', $this->runUrl('default', $taskId), $token);
        $collector = $this->getService(HandledMessageCollector::class);

        $this->assertTrue($data['success']);
        $this->assertCount(1, $collector->messages);
        $this->assertInstanceOf(HeartbeatTask::class, $collector->messages[0]);
    }

    public function testAsyncModeQueuesMessage(): void
    {
        $this->bootClient(['run_mode' => 'async'], true);
        $taskId = $this->findTaskId('reports', 'AsyncMessage');
        $token = $this->fetchCsrfToken();

        $data = $this->requestJson('POST', $this->runUrl('reports', $taskId), $token);
        $this->assertIsArray($data['records']);
        $record = $data['records'][0];
        $this->assertIsArray($record);

        $collector = $this->getService(HandledMessageCollector::class);

        $this->assertSame('queued', $record['status']);
        $this->assertSame('async', $record['transport']);
        $this->assertCount(0, $collector->messages);
    }

    public function testAsyncModeWithoutRoutingHandles(): void
    {
        $this->bootClient(['run_mode' => 'async']);
        $taskId = $this->findTaskId('reports', 'AsyncMessage');
        $token = $this->fetchCsrfToken();

        $data = $this->requestJson('POST', $this->runUrl('reports', $taskId), $token);
        $this->assertIsArray($data['records']);
        $record = $data['records'][0];
        $this->assertIsArray($record);

        $collector = $this->getService(HandledMessageCollector::class);

        $this->assertSame('success', $record['status']);
        $this->assertInstanceOf(AsyncMessage::class, $collector->messages[0]);
    }

    public function testMissingCsrfTokenIsRejected(): void
    {
        $this->bootClient();
        $taskId = $this->findTaskId('test', 'ReportMessage');

        $data = $this->requestJson('POST', $this->runUrl('test', $taskId));
        $collector = $this->getService(HandledMessageCollector::class);

        $this->assertSame(Response::HTTP_FORBIDDEN, $this->getStatusCode());
        $this->assertSame('invalidCsrfToken', $data['message']);
        $this->assertCount(0, $collector->messages);
    }

    public function testInvalidCsrfTokenIsRejected(): void
    {
        $this->bootClient();
        $taskId = $this->findTaskId('test', 'ReportMessage');

        $this->requestJson('POST', $this->runUrl('test', $taskId), 'forged');

        $this->assertSame(Response::HTTP_FORBIDDEN, $this->getStatusCode());
    }

    public function testDisabledManualRun(): void
    {
        $this->bootClient(['allow_manual_run' => false]);
        $taskId = $this->findTaskId('test', 'ReportMessage');
        $token = $this->fetchCsrfToken();

        $data = $this->requestJson('POST', $this->runUrl('test', $taskId), $token);

        $this->assertSame(Response::HTTP_FORBIDDEN, $this->getStatusCode());
        $this->assertSame('manualRunDisabled', $data['message']);
    }

    public function testUnknownTaskReturnsNotFound(): void
    {
        $this->bootClient();
        $token = $this->fetchCsrfToken();

        $data = $this->requestJson('POST', $this->runUrl('test', 'missing'), $token);

        $this->assertSame(Response::HTTP_NOT_FOUND, $this->getStatusCode());
        $this->assertSame('taskNotFound', $data['message']);
    }

    public function testClearHistory(): void
    {
        $this->bootClient();
        $taskId = $this->findTaskId('test', 'ReportMessage');
        $token = $this->fetchCsrfToken();
        $historyUrl = self::API_PREFIX . '/schedules/test/tasks/' . $taskId . '/history';

        $this->requestJson('POST', $this->runUrl('test', $taskId), $token);
        $this->requestJson('DELETE', $historyUrl, $token);
        $deleteStatus = $this->getStatusCode();

        $history = $this->requestJson('GET', $historyUrl);

        $this->assertSame(Response::HTTP_NO_CONTENT, $deleteStatus);
        $this->assertSame([], $history['items']);
    }

    private function runUrl(string $scheduleName, string $taskId): string
    {
        return self::API_PREFIX . '/schedules/' . $scheduleName . '/tasks/' . $taskId . '/run';
    }
}
