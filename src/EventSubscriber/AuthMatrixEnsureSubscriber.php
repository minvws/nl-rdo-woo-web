<?php

declare(strict_types=1);

namespace Shared\EventSubscriber;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ControllerArgumentsEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Security\Http\Attribute\IsGranted;

use function in_array;
use function is_string;
use function str_starts_with;

/**
 * This listener ensures all admin endpoints check an AuthMatrix permission, except whitelisted urls.
 */
#[AsEventListener(priority: -10001)]
readonly class AuthMatrixEnsureSubscriber
{
    public function __invoke(ControllerArgumentsEvent $event): void
    {
        if (! $event->isMainRequest()) {
            return;
        }

        $uri = $event->getRequest()->getRequestUri();

        // Only admin routes are required have an AuthMatrix check
        if (! str_starts_with($uri, '/balie')) {
            return;
        }

        // Admin API routes cannot be checked here, as they execute is_granted only after this event
        if (str_starts_with($uri, '/balie/api/')) {
            return;
        }

        // These admin routes are allowed to not have an AuthMatrix check
        $allowedRoutes = [
            '/balie',
            '/balie/',
            '/balie/2fa',
            '/balie/2fa_check',
            '/balie/contact',
            '/balie/login',
            '/balie/logout',
            '/balie/privacy',
            '/balie/profiel',
            '/balie/toegankelijkheid',
            '/balie/api',
        ];
        if (in_array($uri, $allowedRoutes, true)) {
            return;
        }

        foreach ($event->getAttributes(IsGranted::class) as $isGranted) {
            if (is_string($isGranted->attribute) && str_starts_with($isGranted->attribute, 'AuthMatrix.')) {
                return;
            }
        }

        throw new AccessDeniedHttpException('Please add an isGranted attribute using an AuthMatrixPermission on the controller.');
    }
}
