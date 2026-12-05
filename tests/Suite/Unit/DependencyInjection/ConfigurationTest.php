<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Suite\Unit\DependencyInjection;

use Danilovl\SchedulerUiBundle\DependencyInjection\Configuration;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;

class ConfigurationTest extends TestCase
{
    private Processor $processor;

    protected function setUp(): void
    {
        $this->processor = new Processor;
    }

    public function testDefaultValues(): void
    {
        $config = $this->process([]);

        $this->assertSame('ROLE_ADMIN', $config['required_role']);
        $this->assertSame('/danilovl/scheduler-ui/api', $config['api_prefix']);
        $this->assertSame('cache.app', $config['cache_pool']);
        $this->assertSame(20, $config['history_size']);
        $this->assertTrue($config['allow_manual_run']);
        $this->assertSame('sync', $config['run_mode']);
        $this->assertSame('messenger.default_bus', $config['message_bus']);
        $this->assertSame(30, $config['refresh_interval']);
        $this->assertSame(5, $config['next_runs_count']);
        $this->assertSame(60, $config['overdue_tolerance']);
        $this->assertSame(120, $config['worker_timeout']);
    }

    public function testRequiredRoleCanBeDisabled(): void
    {
        $config = $this->process(['required_role' => null]);

        $this->assertNull($config['required_role']);
    }

    public function testCustomValues(): void
    {
        $config = $this->process([
            'run_mode' => 'async',
            'history_size' => 100,
            'refresh_interval' => 0,
            'allow_manual_run' => false
        ]);

        $this->assertSame('async', $config['run_mode']);
        $this->assertSame(100, $config['history_size']);
        $this->assertSame(0, $config['refresh_interval']);
        $this->assertFalse($config['allow_manual_run']);
    }

    /**
     * @param array<string, mixed> $config
     */
    #[DataProvider('provideInvalidConfigFailsCases')]
    public function testInvalidConfigFails(array $config): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->process($config);
    }

    public static function provideInvalidConfigFailsCases(): Generator
    {
        yield 'unknown run mode' => [
            ['run_mode' => 'later']
        ];
        yield 'zero history size' => [
            ['history_size' => 0]
        ];
        yield 'too big history size' => [
            ['history_size' => 501]
        ];
        yield 'negative refresh' => [
            ['refresh_interval' => -1]
        ];
        yield 'zero next runs' => [
            ['next_runs_count' => 0]
        ];
        yield 'empty cache pool' => [
            ['cache_pool' => '']
        ];
        yield 'small worker timeout' => [
            ['worker_timeout' => 5]
        ];
    }

    /**
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    private function process(array $config): array
    {
        $configuration = new Configuration;

        return $this->processor->processConfiguration($configuration, [Configuration::ALIAS => $config]);
    }
}
