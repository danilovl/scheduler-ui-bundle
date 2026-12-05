<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Suite\Integration\Security;

use Danilovl\SchedulerUiBundle\Tests\Support\Kernel\TestKernel;
use Danilovl\SchedulerUiBundle\Tests\Support\TestCase\WebTestCase;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;

class AccessTest extends WebTestCase
{
    #[DataProvider('provideAnonymousIsAskedToLoginCases')]
    public function testAnonymousIsAskedToLogin(string $method, string $uri): void
    {
        $this->bootClient();

        $this->client->request($method, $uri);

        $this->assertSame(Response::HTTP_UNAUTHORIZED, $this->getStatusCode());
    }

    #[DataProvider('provideAnonymousIsAskedToLoginCases')]
    public function testUserWithoutRoleIsDenied(string $method, string $uri): void
    {
        $this->bootClient();

        $credentials = $this->credentials(TestKernel::USER);
        $this->client->request($method, $uri, server: $credentials);

        $this->assertSame(Response::HTTP_FORBIDDEN, $this->getStatusCode());
    }

    public function testAdminOpensDashboard(): void
    {
        $this->bootClient();

        $credentials = $this->credentials();
        $this->client->request('GET', '/danilovl/scheduler-ui', server: $credentials);

        $this->assertSame(Response::HTTP_OK, $this->getStatusCode());
    }

    public function testCustomRoleIsChecked(): void
    {
        $this->bootClient(['required_role' => 'ROLE_SCHEDULER']);

        $credentials = $this->credentials();
        $url = self::API_PREFIX . '/schedules';
        $this->client->request('GET', $url, server: $credentials);

        $this->assertSame(Response::HTTP_FORBIDDEN, $this->getStatusCode());
    }

    public function testDisabledRoleAllowsAnonymous(): void
    {
        $this->bootClient(['required_role' => null]);

        $url = self::API_PREFIX . '/schedules';
        $this->client->request('GET', $url);

        $this->assertSame(Response::HTTP_OK, $this->getStatusCode());
    }

    public function testCrossSiteRunIsBlocked(): void
    {
        $this->bootClient();

        $server = $this->credentials() + ['HTTP_ORIGIN' => 'https://evil.test'];
        $url = self::API_PREFIX . '/schedules/test/tasks/abc/run';
        $this->client->request('POST', $url, server: $server);

        $this->assertSame(Response::HTTP_FORBIDDEN, $this->getStatusCode());
    }

    public static function provideAnonymousIsAskedToLoginCases(): Generator
    {
        yield 'dashboard' => ['GET', '/danilovl/scheduler-ui'];
        yield 'config' => ['GET', '/danilovl/scheduler-ui/api/config'];
        yield 'schedules' => ['GET', '/danilovl/scheduler-ui/api/schedules'];
        yield 'history' => ['GET', '/danilovl/scheduler-ui/api/schedules/test/tasks/abc/history'];
        yield 'run' => ['POST', '/danilovl/scheduler-ui/api/schedules/test/tasks/abc/run'];
    }
}
