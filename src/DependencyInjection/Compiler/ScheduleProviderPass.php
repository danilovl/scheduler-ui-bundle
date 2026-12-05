<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\DependencyInjection\Compiler;

use Danilovl\SchedulerUiBundle\Service\ScheduleRegistry;
use Symfony\Component\DependencyInjection\Compiler\{
    CompilerPassInterface,
    ServiceLocatorTagPass
};
use Symfony\Component\DependencyInjection\{
    ContainerBuilder,
    Reference
};

final class ScheduleProviderPass implements CompilerPassInterface
{
    public const string TAG = 'scheduler.schedule_provider';

    public function process(ContainerBuilder $container): void
    {
        $hasRegistry = $container->hasDefinition(ScheduleRegistry::class);
        if (!$hasRegistry) {
            return;
        }

        $references = [];
        $taggedServices = $container->findTaggedServiceIds(self::TAG);

        foreach ($taggedServices as $serviceId => $tags) {
            foreach ($tags as $tag) {
                $name = $tag['name'] ?? null;
                if (!is_string($name) || $name === '') {
                    continue;
                }

                $references[$name] = new Reference($serviceId);
            }
        }

        ksort($references);
        $names = array_keys($references);
        $locator = ServiceLocatorTagPass::register($container, $references);

        $container
            ->getDefinition(ScheduleRegistry::class)
            ->setArgument('$providers', $locator)
            ->setArgument('$names', $names);
    }
}
