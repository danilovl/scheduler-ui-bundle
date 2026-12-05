<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Support\TestCase;

use Danilovl\SchedulerUiBundle\Service\CsrfTokenChecker;
use Danilovl\SchedulerUiBundle\Tests\Support\Kernel\TestKernel;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

abstract class WebTestCase extends KernelTestCase
{
    protected const string API_PREFIX = '/danilovl/scheduler-ui/api';

    protected KernelBrowser $client;

    /**
     * @param array<string, mixed> $bundleConfig
     */
    protected function bootClient(array $bundleConfig = [], bool $asyncRouting = false): void
    {
        $this->bootKernel($bundleConfig, $asyncRouting);
        $this->client = $this->createClient();
    }

    /**
     * @return array<string, string>
     */
    protected function credentials(string $username = TestKernel::ADMIN): array
    {
        return [
            'PHP_AUTH_USER' => $username,
            'PHP_AUTH_PW' => TestKernel::PASSWORD
        ];
    }

    /**
     * @return array<mixed>
     */
    protected function requestJson(
        string $method,
        string $uri,
        ?string $csrfToken = null
    ): array {
        $server = $this->credentials() + ['HTTP_ACCEPT' => 'application/json'];

        if ($csrfToken !== null) {
            $headerKey = 'HTTP_' . strtoupper(str_replace('-', '_', CsrfTokenChecker::HEADER));
            $server[$headerKey] = $csrfToken;
        }

        $this->client->request($method, $uri, server: $server);
        $content = $this->client->getResponse()->getContent();

        $data = json_decode((string) $content, true);

        return is_array($data) ? $data : [];
    }

    protected function fetchCsrfToken(): string
    {
        $crawler = $this->client->request('GET', '/danilovl/scheduler-ui', server: $this->credentials());
        $token = $crawler->filterXPath('//div[@id="app"]')->attr('data-csrf-token');

        return (string) $token;
    }

    protected function getStatusCode(): int
    {
        return $this->client->getResponse()->getStatusCode();
    }

    /**
     * @param array<mixed> $data
     * @return array<mixed>
     */
    protected function findTask(
        array $data,
        string $scheduleName,
        string $title
    ): array {
        $schedules = $data['schedules'] ?? [];
        if (!is_array($schedules)) {
            return [];
        }

        foreach ($schedules as $schedule) {
            if (!is_array($schedule) || $schedule['name'] !== $scheduleName || !is_array($schedule['tasks'])) {
                continue;
            }

            foreach ($schedule['tasks'] as $task) {
                if (is_array($task) && $task['title'] === $title) {
                    return $task;
                }
            }
        }

        return [];
    }

    protected function findTaskId(string $scheduleName, string $title): string
    {
        $url = self::API_PREFIX . '/schedules';
        $data = $this->requestJson('GET', $url);
        $task = $this->findTask($data, $scheduleName, $title);
        $id = $task['id'] ?? '';

        return is_string($id) ? $id : '';
    }
}
