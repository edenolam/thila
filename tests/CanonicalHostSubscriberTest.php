<?php

namespace App\Tests;

use App\EventSubscriber\CanonicalHostSubscriber;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class CanonicalHostSubscriberTest extends TestCase
{
    public function testWwwRedirectPreservesRequestPathAndQuery(): void
    {
        $event = new RequestEvent($this->createMock(HttpKernelInterface::class), Request::create('https://www.thila.eu/blog?categorie=Test&page=2', 'POST'), HttpKernelInterface::MAIN_REQUEST);
        (new CanonicalHostSubscriber('prod'))->onRequest($event);
        self::assertNotNull($event->getResponse());
        self::assertSame(308, $event->getResponse()->getStatusCode());
        self::assertSame('https://thila.eu/blog?categorie=Test&page=2', $event->getResponse()->headers->get('Location'));
    }

    public function testCanonicalAndLocalHostsAreNotRedirected(): void
    {
        foreach ([['prod', 'https://thila.eu/'], ['dev', 'https://www.thila.eu/'], ['test', 'http://localhost/']] as [$environment, $url]) {
            $event = new RequestEvent($this->createMock(HttpKernelInterface::class), Request::create($url), HttpKernelInterface::MAIN_REQUEST);
            (new CanonicalHostSubscriber($environment))->onRequest($event);
            self::assertFalse($event->hasResponse());
        }
    }
}
