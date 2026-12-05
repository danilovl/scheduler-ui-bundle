<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle;

use Danilovl\SchedulerUiBundle\DependencyInjection\Compiler\ScheduleProviderPass;
use Danilovl\SchedulerUiBundle\DependencyInjection\SchedulerUiExtension;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;

final class SchedulerUiBundle extends Bundle
{
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->addCompilerPass(new ScheduleProviderPass, PassConfig::TYPE_BEFORE_OPTIMIZATION, -16);
    }

    public function getContainerExtension(): ExtensionInterface
    {
        return new SchedulerUiExtension;
    }
}
