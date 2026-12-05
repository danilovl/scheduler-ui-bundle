<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\DependencyInjection;

use Danilovl\SchedulerUiBundle\Enum\RunMode;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

final class Configuration implements ConfigurationInterface
{
    public const string ALIAS = 'danilovl_scheduler_ui';

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder(self::ALIAS);
        $rootNode = $treeBuilder->getRootNode();

        $runModes = array_column(RunMode::cases(), 'value');

        $rootNode
            ->children()
                ->scalarNode('required_role')
                    ->info('Role required to open the dashboard and the API. Set to null to disable the check (then protect the routes with access_control).')
                    ->defaultValue('ROLE_ADMIN')
                ->end()
                ->scalarNode('api_prefix')
                    ->info('Prefix of the API routes.')
                    ->defaultValue('/danilovl/scheduler-ui/api')
                    ->cannotBeEmpty()
                ->end()
                ->scalarNode('cache_pool')
                    ->info('PSR-6 cache pool service that stores the run history and worker heartbeats. It must be shared by the web server and the workers.')
                    ->defaultValue('cache.app')
                    ->cannotBeEmpty()
                ->end()
                ->integerNode('history_size')
                    ->info('How many runs are kept per task.')
                    ->defaultValue(20)
                    ->min(1)
                    ->max(500)
                ->end()
                ->booleanNode('allow_manual_run')
                    ->info('Show the "Run now" button and allow the run endpoint.')
                    ->defaultTrue()
                ->end()
                ->booleanNode('allow_pause')
                    ->info('Show the "Pause" button: a paused task is skipped by the worker until it is resumed.')
                    ->defaultTrue()
                ->end()
                ->enumNode('run_mode')
                    ->info('sync: handle the message in the web request by its handlers; async: dispatch it on the message bus (queued when it is routed to a transport).')
                    ->values($runModes)
                    ->defaultValue(RunMode::Sync->value)
                ->end()
                ->scalarNode('message_bus')
                    ->info('Message bus service used for manual runs.')
                    ->defaultValue('messenger.default_bus')
                    ->cannotBeEmpty()
                ->end()
                ->integerNode('refresh_interval')
                    ->info('Auto refresh interval of the dashboard in seconds, 0 disables it.')
                    ->defaultValue(30)
                    ->min(0)
                ->end()
                ->integerNode('next_runs_count')
                    ->info('How many upcoming run dates are previewed per task.')
                    ->defaultValue(5)
                    ->min(1)
                    ->max(50)
                ->end()
                ->integerNode('overdue_tolerance')
                    ->info('Seconds after the expected run date before a task is marked as overdue.')
                    ->defaultValue(60)
                    ->min(0)
                ->end()
                ->integerNode('worker_timeout')
                    ->info('Seconds without a heartbeat after which a scheduler worker is considered stale.')
                    ->defaultValue(120)
                    ->min(10)
                ->end()
            ->end();

        return $treeBuilder;
    }
}
