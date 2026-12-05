<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Support\Kernel;

use Danilovl\SchedulerUiBundle\SchedulerUiBundle;
use Danilovl\SchedulerUiBundle\Tests\Support\Mock\Message\AsyncMessage;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    public const string ADMIN = 'admin';

    public const string USER = 'user';

    public const string PASSWORD = 'secret';

    public const string NOW = '2026-06-15 12:00:00';

    /**
     * @param array<string, mixed> $bundleConfig
     */
    public function __construct(
        string $environment,
        bool $debug,
        private readonly array $bundleConfig = [],
        private readonly bool $asyncRouting = false
    ) {
        parent::__construct($environment, $debug);
    }

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle;
        yield new TwigBundle;
        yield new SecurityBundle;
        yield new SchedulerUiBundle;
    }

    public function getProjectDir(): string
    {
        return dirname(__DIR__, 3);
    }

    public function getCacheDir(): string
    {
        return sys_get_temp_dir() . '/scheduler-ui-bundle/' . $this->getCacheKey() . '/cache';
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir() . '/scheduler-ui-bundle/' . $this->getCacheKey() . '/log';
    }

    protected function configureContainer(ContainerConfigurator $configurator): void
    {
        $routing = $this->asyncRouting ? [AsyncMessage::class => 'async'] : [];

        $configurator->extension('framework', [
            'test' => true,
            'secret' => 'test',
            'http_method_override' => false,
            'handle_all_throwables' => true,
            'php_errors' => ['log' => true],
            'router' => ['utf8' => true],
            'session' => ['storage_factory_id' => 'session.storage.factory.mock_file'],
            'csrf_protection' => true,
            'cache' => ['app' => 'cache.adapter.filesystem'],
            'messenger' => [
                'transports' => ['async' => 'in-memory://'],
                'routing' => $routing
            ]
        ]);

        $configurator->extension('security', [
            'password_hashers' => [InMemoryUser::class => 'plaintext'],
            'providers' => [
                'users' => [
                    'memory' => [
                        'users' => [
                            self::ADMIN => [
                                'password' => self::PASSWORD,
                                'roles' => ['ROLE_ADMIN']
                            ],
                            self::USER => [
                                'password' => self::PASSWORD,
                                'roles' => ['ROLE_USER']
                            ]
                        ]
                    ]
                ]
            ],
            'firewalls' => [
                'main' => [
                    'lazy' => true,
                    'provider' => 'users',
                    'http_basic' => true
                ]
            ]
        ]);

        if (count($this->bundleConfig) > 0) {
            $configurator->extension('danilovl_scheduler_ui', $this->bundleConfig);
        }

        $services = $configurator->services()
            ->defaults()
            ->autowire()
            ->autoconfigure()
            ->public();

        $services->set('logger', NullLogger::class);
        $services->set('clock', MockClock::class)->args([self::NOW]);
        $mockDirectory = dirname(__DIR__) . '/Mock/';
        $mockMessageDirectory = dirname(__DIR__) . '/Mock/Message';
        $services->load('Danilovl\\SchedulerUiBundle\\Tests\\Support\\Mock\\', $mockDirectory)
            ->exclude($mockMessageDirectory);
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import('@SchedulerUiBundle/Resources/config/routing.yaml');
    }

    private function getCacheKey(): string
    {
        $key = serialize($this->bundleConfig) . '_' . $this->asyncRouting;

        return md5($key) . '_' . $this->environment;
    }
}
