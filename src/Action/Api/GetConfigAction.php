<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Action\Api;

use Danilovl\SchedulerUiBundle\Service\ConfigurationProvider;
use Symfony\Component\HttpFoundation\JsonResponse;

readonly class GetConfigAction
{
    public function __construct(private ConfigurationProvider $configurationProvider) {}

    public function __invoke(): JsonResponse
    {
        $configView = $this->configurationProvider->toView();

        return new JsonResponse($configView);
    }
}
