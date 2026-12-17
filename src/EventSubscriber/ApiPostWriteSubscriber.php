<?php

declare(strict_types=1);

namespace Shared\EventSubscriber;

use ApiPlatform\Symfony\EventListener\EventPriorities;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ViewEvent;
use Symfony\Component\HttpKernel\KernelEvents;

use function get_debug_type;
use function in_array;
use function is_object;

final readonly class ApiPostWriteSubscriber
{
    public function __construct(
        private LoggerInterface $logger,
    ) {
    }

    #[AsEventListener(event: KernelEvents::VIEW, priority: EventPriorities::POST_WRITE)]
    public function postWriteLog(ViewEvent $event): void
    {
        $request = $event->getRequest();

        $method = $request->getMethod();
        if (! in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return;
        }

        $controllerResult = $event->getControllerResult();
        if (! is_object($controllerResult)) {
            return;
        }

        $this->logger->info('ApiPostWrite handle succesful', [
            'type' => get_debug_type($controllerResult),
            'resource' => $request->attributes->get('_api_resource_class'),
            'method' => $method,
        ]);
    }
}
