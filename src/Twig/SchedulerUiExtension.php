<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Twig;

use Symfony\Component\Asset\Packages;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class SchedulerUiExtension extends AbstractExtension
{
    private const string ENTRYPOINT_NAME = 'scheduler_ui';

    private const string BUNDLE_PUBLIC_PATH = 'bundles/schedulerui/build/';

    public function __construct(
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
        private readonly ?Packages $packages = null
    ) {}

    public function getFunctions(): array
    {
        return [
            new TwigFunction(
                'danilovl_scheduler_ui_assets',
                $this->renderAssets(...),
                [
                    'is_safe' => ['html']
                ]
            )
        ];
    }

    public function renderAssets(): string
    {
        $entrypointsPath = $this->getEntrypointsPath();

        if (!file_exists($entrypointsPath)) {
            return sprintf('<!-- SchedulerUiBundle: entrypoints.json not found at %s, run "php bin/console assets:install" -->', $entrypointsPath);
        }

        $content = file_get_contents($entrypointsPath);
        if ($content === false) {
            return sprintf('<!-- SchedulerUiBundle: could not read %s -->', $entrypointsPath);
        }

        $entrypoints = json_decode($content, true);
        if (!is_array($entrypoints) || !isset($entrypoints['entrypoints']) || !is_array($entrypoints['entrypoints'])) {
            return sprintf('<!-- SchedulerUiBundle: entrypoints key not found or invalid in %s -->', $entrypointsPath);
        }

        $assets = $entrypoints['entrypoints'][self::ENTRYPOINT_NAME] ?? null;
        if (!is_array($assets)) {
            return sprintf('<!-- SchedulerUiBundle: entrypoint "%s" not found in %s -->', self::ENTRYPOINT_NAME, $entrypointsPath);
        }

        $html = '';

        $cssFiles = $assets['css'] ?? [];
        if (is_array($cssFiles)) {
            foreach ($cssFiles as $css) {
                if (is_string($css)) {
                    $url = $this->getUrl($css);
                    $html .= sprintf('<link rel="stylesheet" href="%s">', $url);
                }
            }
        }

        $jsFiles = $assets['js'] ?? [];
        if (is_array($jsFiles)) {
            foreach ($jsFiles as $js) {
                if (is_string($js)) {
                    $url = $this->getUrl($js);
                    $html .= sprintf('<script src="%s" defer></script>', $url);
                }
            }
        }

        return $html;
    }

    public function getEntrypointsPath(): string
    {
        return $this->projectDir . '/public/' . self::BUNDLE_PUBLIC_PATH . 'entrypoints.json';
    }

    private function getUrl(string $path): string
    {
        $url = $this->packages !== null ? $this->packages->getUrl($path) : $path;

        return htmlspecialchars($url, ENT_QUOTES);
    }
}
