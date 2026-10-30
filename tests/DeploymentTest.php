<?php

declare(strict_types=1);

namespace App\Tests;

use App\Command\SeedContentCommand;
use App\Entity\Section;
use App\EventSubscriber\MaintenanceSubscriber;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class DeploymentTest extends WebTestCase
{
    public function testHealthChecksTheDatabaseWithoutExposingConfiguration(): void
    {
        $client = static::createClient();
        $client->request('GET', '/health');
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/json');
        $data = json_decode($client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(['status', 'release'], array_keys($data));
        self::assertSame('ok', $data['status']);
        self::assertStringContainsString('no-store', $client->getResponse()->headers->get('Cache-Control'));
    }

    public function testMaintenanceBlocksEditingButPreservesHealthCheck(): void
    {
        $dir = sys_get_temp_dir().'/thila-maintenance-'.bin2hex(random_bytes(6));
        mkdir($dir);
        touch($dir.'/.maintenance');
        try {
            $subscriber = new MaintenanceSubscriber($dir);
            $kernel = $this->createMock(HttpKernelInterface::class);
            foreach (['/', '/admin/article/new'] as $path) {
                $event = new RequestEvent($kernel, Request::create($path), HttpKernelInterface::MAIN_REQUEST);
                $subscriber->onRequest($event);
                self::assertTrue($event->hasResponse());
                self::assertSame(503, $event->getResponse()->getStatusCode());
            }
            $event = new RequestEvent($kernel, Request::create('/health'), HttpKernelInterface::MAIN_REQUEST);
            $subscriber->onRequest($event);
            self::assertFalse($event->hasResponse());
        } finally {
            unlink($dir.'/.maintenance');
            rmdir($dir);
        }
    }

    public function testDeploymentInitializationPreservesIntentionalBlankText(): void
    {
        self::bootKernel();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $section = $em->getRepository(Section::class)->findOneBy(['code' => 'hero']);
        $original = $section->getEyebrow();
        $section->setEyebrow('');
        $em->flush();
        try {
            $tester = new CommandTester(static::getContainer()->get(SeedContentCommand::class));
            $tester->execute([]);
            self::assertSame(0, $tester->getStatusCode());
            $em->refresh($section);
            self::assertSame('', $section->getEyebrow());
        } finally {
            $section->setEyebrow($original);
            $em->flush();
        }
    }
}
