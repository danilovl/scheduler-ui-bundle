<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Controller;

use Danilovl\SchedulerUiBundle\Service\{
    ConfigurationProvider,
    CsrfTokenChecker
};
use Symfony\Component\HttpFoundation\{
    Request,
    Response
};
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

#[AsController]
final readonly class DashboardController
{
    public function __construct(
        private Environment $twig,
        private UrlGeneratorInterface $urlGenerator,
        private CsrfTokenChecker $csrfTokenChecker,
        private ConfigurationProvider $configurationProvider
    ) {}

    #[Route(
        path: '/danilovl/scheduler-ui',
        name: 'danilovl_scheduler_ui_index',
        methods: [Request::METHOD_GET]
    )]
    public function index(): Response
    {
        $configUrl = $this->urlGenerator->generate('danilovl_scheduler_ui_api_config');
        $apiPrefix = substr($configUrl, 0, -strlen('/config'));

        $content = $this->twig->render('@SchedulerUi/dashboard/index.html.twig', [
            'apiPrefix' => $apiPrefix,
            'csrfToken' => $this->csrfTokenChecker->getToken() ?? '',
            'config' => $this->configurationProvider->toView()
        ]);

        return new Response($content);
    }
}
