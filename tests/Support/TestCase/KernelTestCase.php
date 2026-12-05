<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Support\TestCase;

use Danilovl\SchedulerUiBundle\Tests\Support\Kernel\TestKernel;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Filesystem\Filesystem;

abstract class KernelTestCase extends TestCase
{
    protected ?TestKernel $kernel = null;

    protected ContainerInterface $container;

    protected function tearDown(): void
    {
        if ($this->kernel !== null) {
            $cacheDir = $this->kernel->getCacheDir();
            $this->kernel->shutdown();
            $this->kernel = null;

            $filesystem = new Filesystem;
            $filesystem->remove($cacheDir);
        }

        parent::tearDown();
    }

    /**
     * @param array<string, mixed> $bundleConfig
     */
    protected function bootKernel(array $bundleConfig = [], bool $asyncRouting = false): void
    {
        $this->kernel = new TestKernel('test', true, $bundleConfig, $asyncRouting);
        $this->kernel->boot();

        /** @var ContainerInterface $container */
        $container = $this->kernel->getContainer()->get('test.service_container');
        $this->container = $container;
    }

    protected function createClient(): KernelBrowser
    {
        /** @var KernelBrowser $client */
        $client = $this->container->get('test.client');
        $client->disableReboot();

        return $client;
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    protected function getService(string $class): object
    {
        /** @var T $service */
        $service = $this->container->get($class);

        return $service;
    }
}
