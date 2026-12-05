<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Suite\Unit\EventListener;

use Danilovl\SchedulerUiBundle\EventListener\SameOriginRequestListener;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\{
    Request,
    Response
};
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

class SameOriginRequestListenerTest extends TestCase
{
    /**
     * @param array<string, string> $headers
     */
    #[DataProvider('provideCrossSiteDetectionCases')]
    public function testCrossSiteDetection(
        string $method,
        string $route,
        array $headers,
        bool $blocked
    ): void {
        $server = ['HTTP_HOST' => 'example.com'];
        foreach ($headers as $name => $value) {
            $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
            $server[$key] = $value;
        }

        $request = new Request(attributes: ['_route' => $route], server: $server);
        $request->setMethod($method);

        $kernel = $this->createStub(HttpKernelInterface::class);
        $event = new RequestEvent($kernel, $request, HttpKernelInterface::MAIN_REQUEST);

        $listener = new SameOriginRequestListener;
        $listener($event);

        $this->assertSame($blocked, $event->hasResponse());

        if ($blocked) {
            $statusCode = $event->getResponse()?->getStatusCode();
            $this->assertSame(Response::HTTP_FORBIDDEN, $statusCode);
        }
    }

    public static function provideCrossSiteDetectionCases(): Generator
    {
        $route = 'danilovl_scheduler_ui_api_run';

        yield 'same origin post' => [
            'POST',
            $route,
            [
                'Origin' => 'http://example.com',
                'Sec-Fetch-Site' => 'same-origin'
            ],
            false
        ];
        yield 'foreign origin post' => [
            'POST',
            $route,
            ['Origin' => 'http://evil.test'],
            true
        ];
        yield 'cross site fetch' => [
            'POST',
            $route,
            ['Sec-Fetch-Site' => 'cross-site'],
            true
        ];
        yield 'safe method' => [
            'GET',
            $route,
            ['Origin' => 'http://evil.test'],
            false
        ];
        yield 'other route' => [
            'POST',
            'app_form',
            ['Origin' => 'http://evil.test'],
            false
        ];
        yield 'no headers' => ['POST', $route, [], false];
    }
}
