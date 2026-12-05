<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Tests\Suite\Unit\EventListener;

use Danilovl\SchedulerUiBundle\EventListener\RequiredRoleRequestListener;
use Danilovl\SchedulerUiBundle\Service\ConfigurationProvider;
use LogicException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

class RequiredRoleRequestListenerTest extends TestCase
{
    public function testGrantedRolePasses(): void
    {
        $listener = $this->createListener('ROLE_ADMIN', true);
        $event = $this->createEvent('danilovl_scheduler_ui_index');

        $listener($event);

        $this->assertFalse($event->hasResponse());
    }

    public function testMissingRoleIsDenied(): void
    {
        $listener = $this->createListener('ROLE_ADMIN', false);
        $event = $this->createEvent('danilovl_scheduler_ui_api_run');

        $this->expectException(AccessDeniedException::class);

        $listener($event);
    }

    public function testOtherRoutesAreIgnored(): void
    {
        $listener = $this->createListener('ROLE_ADMIN', false);
        $event = $this->createEvent('app_home');

        $listener($event);

        $this->assertFalse($event->hasResponse());
    }

    public function testDisabledRoleSkipsCheck(): void
    {
        $listener = $this->createListener(null, false);
        $event = $this->createEvent('danilovl_scheduler_ui_index');

        $listener($event);

        $this->assertFalse($event->hasResponse());
    }

    public function testMissingSecurityThrows(): void
    {
        $configurationProvider = new ConfigurationProvider(requiredRole: 'ROLE_ADMIN');
        $listener = new RequiredRoleRequestListener($configurationProvider);
        $event = $this->createEvent('danilovl_scheduler_ui_index');

        $this->expectException(LogicException::class);

        $listener($event);
    }

    private function createListener(?string $role, bool $isGranted): RequiredRoleRequestListener
    {
        $configurationProvider = new ConfigurationProvider(requiredRole: $role);
        $authorizationChecker = $this->createStub(AuthorizationCheckerInterface::class);
        $authorizationChecker->method('isGranted')->willReturn($isGranted);

        return new RequiredRoleRequestListener($configurationProvider, $authorizationChecker);
    }

    private function createEvent(string $route): RequestEvent
    {
        $request = new Request(attributes: ['_route' => $route]);
        $kernel = $this->createStub(HttpKernelInterface::class);

        return new RequestEvent($kernel, $request, HttpKernelInterface::MAIN_REQUEST);
    }
}
