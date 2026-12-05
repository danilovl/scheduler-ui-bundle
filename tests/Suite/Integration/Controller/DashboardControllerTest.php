<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Suite\Integration\Controller;

use Danilovl\SchedulerUiBundle\Tests\Support\TestCase\WebTestCase;
use Symfony\Component\Routing\RouterInterface;

class DashboardControllerTest extends WebTestCase
{
    protected function setUp(): void
    {
        $this->bootClient(['refresh_interval' => 15]);
    }

    public function testPageContainsAppData(): void
    {
        $credentials = $this->credentials();
        $crawler = $this->client->request('GET', '/danilovl/scheduler-ui', server: $credentials);
        $app = $crawler->filterXPath('//div[@id="app"]');

        $apiPrefix = $app->attr('data-api-prefix');
        $csrfToken = (string) $app->attr('data-csrf-token');
        $config = json_decode((string) $app->attr('data-config'), true);
        $this->assertIsArray($config);

        $this->assertSame(self::API_PREFIX, $apiPrefix);
        $this->assertNotSame('', $csrfToken);
        $this->assertSame(15, $config['refreshInterval']);
    }

    public function testRouteNames(): void
    {
        $router = $this->getService(RouterInterface::class);
        $routes = $router->getRouteCollection();

        $indexPath = $routes->get('danilovl_scheduler_ui_index')?->getPath();
        $runPath = $routes->get('danilovl_scheduler_ui_api_run')?->getPath();

        $this->assertSame('/danilovl/scheduler-ui', $indexPath);
        $this->assertSame('/danilovl/scheduler-ui/api/schedules/{schedule}/tasks/{task}/run', $runPath);
        $this->assertNotNull($routes->get('danilovl_scheduler_ui_api_schedules'));
        $this->assertNotNull($routes->get('danilovl_scheduler_ui_api_history'));
        $this->assertNotNull($routes->get('danilovl_scheduler_ui_api_history_clear'));
        $this->assertNotNull($routes->get('danilovl_scheduler_ui_api_config'));
    }
}
