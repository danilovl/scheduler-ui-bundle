<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\DependencyInjection;

use Danilovl\SchedulerUiBundle\Enum\RunMode;
use Danilovl\SchedulerUiBundle\Service\{
    ConfigurationProvider,
    ManualRunner,
    RunHistoryStorage,
    TaskPauseStorage,
    WorkerHeartbeatStorage
};
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\{
    ContainerBuilder,
    Reference
};
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

final class SchedulerUiExtension extends Extension
{
    /**
     * @param array<string, mixed> $configs
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration;
        $config = $this->processConfiguration($configuration, $configs);

        $configDirectory = __DIR__ . '/../Resources/config';
        $fileLocator = new FileLocator($configDirectory);
        $loader = new YamlFileLoader($container, $fileLocator);
        $loader->load('services.yaml');

        /** @var string|null $requiredRole */
        $requiredRole = $config['required_role'];
        /** @var string $apiPrefix */
        $apiPrefix = $config['api_prefix'];
        /** @var string $cachePool */
        $cachePool = $config['cache_pool'];
        /** @var string $messageBus */
        $messageBus = $config['message_bus'];
        /** @var string $runMode */
        $runMode = $config['run_mode'];

        $container->setParameter('danilovl_scheduler_ui.api_prefix', rtrim($apiPrefix, '/'));
        $container->setParameter('danilovl_scheduler_ui.required_role', $requiredRole === '' ? null : $requiredRole);

        $container
            ->register(ConfigurationProvider::class, ConfigurationProvider::class)
            ->setArguments([
                '$requiredRole' => $requiredRole === '' ? null : $requiredRole,
                '$historySize' => $config['history_size'],
                '$allowManualRun' => $config['allow_manual_run'],
                '$allowPause' => $config['allow_pause'],
                '$runMode' => RunMode::from($runMode),
                '$refreshInterval' => $config['refresh_interval'],
                '$nextRunsCount' => $config['next_runs_count'],
                '$overdueTolerance' => $config['overdue_tolerance'],
                '$workerTimeout' => $config['worker_timeout']
            ]);

        $cacheReference = new Reference($cachePool);

        $container
            ->getDefinition(RunHistoryStorage::class)
            ->setArgument('$cache', $cacheReference);

        $container
            ->getDefinition(WorkerHeartbeatStorage::class)
            ->setArgument('$cache', $cacheReference);

        $container
            ->getDefinition(TaskPauseStorage::class)
            ->setArgument('$cache', $cacheReference);

        $messageBusReference = new Reference($messageBus);

        $container
            ->getDefinition(ManualRunner::class)
            ->setArgument('$messageBus', $messageBusReference);
    }

    public function getAlias(): string
    {
        return Configuration::ALIAS;
    }
}
