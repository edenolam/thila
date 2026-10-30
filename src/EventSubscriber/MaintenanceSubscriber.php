<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class MaintenanceSubscriber implements EventSubscriberInterface
{
    public function __construct(#[Autowire(env: 'resolve:PUBLIC_DIR')] private string $publicDir)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['onRequest', 64]];
    }

    public function onRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest() || '/health' === $event->getRequest()->getPathInfo() || !is_file($this->publicDir.'/.maintenance')) {
            return;
        }
        $event->setResponse(new Response('<!doctype html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Mise à jour · THILA</title><main><h1>Le site se met à jour.</h1><p>Nous serons de retour dans quelques instants.</p></main></html>', 503, ['Retry-After' => '60', 'Cache-Control' => 'no-store', 'Content-Type' => 'text/html; charset=UTF-8']));
    }
}
