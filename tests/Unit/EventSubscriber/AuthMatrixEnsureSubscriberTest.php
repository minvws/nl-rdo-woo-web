<?php

declare(strict_types=1);

namespace Shared\Tests\Unit\EventSubscriber;

use Mockery;
use Mockery\MockInterface;
use Shared\EventSubscriber\AuthMatrixEnsureSubscriber;
use Shared\Tests\Unit\UnitTestCase;
use Symfony\Component\HttpFoundation\ParameterBag;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ControllerArgumentsEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class AuthMatrixEnsureSubscriberTest extends UnitTestCase
{
    private AuthMatrixEnsureSubscriber $subscriber;
    private Request&MockInterface $request;

    protected function setUp(): void
    {
        $this->request = Mockery::mock(Request::class);
        $this->request->attributes = new ParameterBag();
        $this->subscriber = new AuthMatrixEnsureSubscriber();
    }

    public function testOnlyMainRequestsAreChecked(): void
    {
        $event = new ControllerArgumentsEvent(
            Mockery::mock(Kernel::class),
            static fn () => true,
            [],
            $this->request,
            HttpKernelInterface::SUB_REQUEST,
        );

        $this->expectNotToPerformAssertions();

        $this->subscriber->__invoke($event);
    }

    public function testNonBalieUrlsAreNotChecked(): void
    {
        $this->request->expects('getRequestUri')->andReturn('/contact');

        $event = new ControllerArgumentsEvent(
            Mockery::mock(Kernel::class),
            static fn () => true,
            [],
            $this->request,
            HttpKernelInterface::MAIN_REQUEST,
        );

        $this->subscriber->__invoke($event);
    }

    public function testWhitelistedAdminUrlIsNotChecked(): void
    {
        $this->request->expects('getRequestUri')->andReturn('/balie/profiel');

        $event = new ControllerArgumentsEvent(
            Mockery::mock(Kernel::class),
            static fn () => true,
            [],
            $this->request,
            HttpKernelInterface::MAIN_REQUEST,
        );

        $this->subscriber->__invoke($event);
    }

    public function testBalieUrlWithoutIsGrantedAttributeTriggersAccessDenied(): void
    {
        $this->request->expects('getRequestUri')->andReturn('/balie/dossiers');

        $event = new ControllerArgumentsEvent(
            Mockery::mock(Kernel::class),
            static fn () => true,
            [],
            $this->request,
            HttpKernelInterface::MAIN_REQUEST,
        );

        $this->expectException(AccessDeniedHttpException::class);

        $this->subscriber->__invoke($event);
    }

    public function testBalieUrlWithNonAuthMatrixIsGrantedAttributeTriggersAccessDenied(): void
    {
        $this->request->expects('getRequestUri')->andReturn('/balie/dossiers');

        $event = new ControllerArgumentsEvent(
            Mockery::mock(Kernel::class),
            #[IsGranted('ROLE_TENANT_ADMIN')]
            static function (): bool {
                return true;
            },
            [],
            $this->request,
            HttpKernelInterface::MAIN_REQUEST,
        );

        $this->expectException(AccessDeniedHttpException::class);

        $this->subscriber->__invoke($event);
    }

    public function testBalieUrlWithAuthMatrixIsGrantedAttributeIsAccepted(): void
    {
        $this->request->expects('getRequestUri')->andReturn('/balie/dossiers');

        $event = new ControllerArgumentsEvent(
            Mockery::mock(Kernel::class),
            #[IsGranted('AuthMatrix.dossier.read')]
            static function (): bool {
                return true;
            },
            [],
            $this->request,
            HttpKernelInterface::MAIN_REQUEST,
        );

        $this->subscriber->__invoke($event);
    }
}
