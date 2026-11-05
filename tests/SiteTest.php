<?php

namespace App\Tests;

use App\Entity\Article;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Mime\Email;

final class SiteTest extends WebTestCase
{
    public function testPublicPagesAndAdminProtection(): void
    {
        $client = static::createClient();
        foreach (['/', '/blog', '/mentions-legales', '/confidentialite', '/connexion'] as $url) {
            $client->request('GET', $url);
            self::assertResponseIsSuccessful();
            self::assertSelectorExists('h1');
        }
        $client->request('GET', '/admin');
        self::assertResponseRedirects('/connexion');
        $client->request('GET', '/blog/inexistant');
        self::assertResponseStatusCodeSame(404);
        $client->request('GET', '/blog?categorie=inexistante');
        self::assertResponseStatusCodeSame(404);
    }

    public function testDraftsFutureDatesCategoriesAndSanitization(): void
    {
        $client = static::createClient();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        foreach (['test-visible', 'test-draft', 'test-future'] as $slug) {
            $existing = $em->getRepository(Article::class)->findOneBy(['slug' => $slug]);
            if ($existing) {
                $em->remove($existing);
            }
        }
        $em->flush();
        foreach (['test-visible', 'test-draft', 'test-future'] as $slug) {
            $article = (new Article())->setTitle($slug)->setSlug($slug)->setCategory('Fonctionnement cognitif')->setExcerpt('Un résumé lisible.')->setContent('<p>Un texte utile.</p><script>alert(1)</script>')->setPublished('test-draft' !== $slug)->setPublishedAt(new \DateTimeImmutable('test-future' === $slug ? '+1 day' : '-1 day'));
            $em->persist($article);
        }
        $em->flush();
        $client->request('GET', '/');
        self::assertSelectorTextContains('.article-grid', 'test-visible');
        self::assertSelectorTextNotContains('.article-grid', 'test-draft');
        self::assertSelectorTextNotContains('.article-grid', 'test-future');
        $client->request('GET', '/blog/test-visible');
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.reading script');
        $client->request('GET', '/blog/test-draft');
        self::assertResponseStatusCodeSame(404);
        $client->request('GET', '/blog/test-future');
        self::assertResponseStatusCodeSame(404);
        $client->request('GET', '/blog?categorie=Entrepreneuriat%20atypique');
        self::assertSelectorTextNotContains('.article-grid', 'test-visible');
        $client->request('GET', '/blog?categorie=Fonctionnement%20cognitif');
        self::assertSelectorTextContains('.article-grid', 'test-visible');
    }

    public function testContactValidationCsrfAndDelivery(): void
    {
        $client = static::createClient();
        static::getContainer()->get('limiter.contact')->create('127.0.0.1')->reset();
        $crawler = $client->request('GET', '/');
        $message = "Bonjour, je souhaite échanger sur un atelier.\n<script>alert('test')</script>";
        $form = $crawler->selectButton('Envoyer mon message ↗')->form(['contact[name]' => 'Nina', 'contact[email]' => 'nina@example.test', 'contact[organization]' => 'THILA & partenaires', 'contact[message]' => $message]);
        $client->submit($form);
        self::assertResponseRedirects('/#contact', 303);
        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $email);
        self::assertEmailAddressContains($email, 'Reply-To', 'nina@example.test');
        self::assertCount(1, $email->getAttachments());
        $logo = $email->getAttachments()[0];
        self::assertSame('inline', $logo->getDisposition());
        self::assertSame('thila-logo', $logo->getName());
        self::assertSame(file_get_contents(dirname(__DIR__).'/public/assets/brand/thila-header.png'), $logo->getBody());
        self::assertStringContainsString('src="cid:thila-logo"', $email->getHtmlBody());
        self::assertStringContainsString($message, $email->getTextBody());
        self::assertStringContainsString('THILA &amp; partenaires', $email->getHtmlBody());
        self::assertStringContainsString('mailto:nina@example.test', $email->getHtmlBody());
        self::assertStringContainsString('<br', $email->getHtmlBody());
        self::assertStringContainsString('&lt;script&gt;', $email->getHtmlBody());
        self::assertStringNotContainsString('<script>', $email->getHtmlBody());
        $client->followRedirect();
        self::assertSelectorTextContains('[role="status"]', 'Merci pour votre message');
        $client->request('POST', '/', ['contact' => ['name' => 'Nina', 'email' => 'nina@example.test', 'message' => 'Message sans jeton de sécurité.']]);
        self::assertResponseStatusCodeSame(422);
    }

    public function testAdminPagesAndArticleForm(): void
    {
        $client = static::createClient();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $user = $em->getRepository(User::class)->findOneBy(['email' => 'admin@example.test']) ?? (new User())->setEmail('admin@example.test')->setPassword('not-a-login-password');
        $user->setPassword(static::getContainer()->get(\Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface::class)->hashPassword($user, 'a-test-password-only'));
        $em->persist($user);
        $em->flush();
        $crawler = $client->request('GET', '/connexion');
        $client->submit($crawler->selectButton('Se connecter ↗')->form(['_username' => 'admin@example.test', '_password' => 'a-test-password-only']));
        self::assertResponseRedirects('/admin');
        foreach (['/admin', '/admin/article', '/admin/article/new', '/admin/section'] as $url) {
            $client->request('GET', $url);
            self::assertResponseIsSuccessful();
        }
    }

    public function testContactRejectsSpamAndThrottlesRepeatedRequests(): void
    {
        $client = static::createClient();
        static::getContainer()->get('limiter.contact')->create('127.0.0.1')->reset();
        $crawler = $client->request('GET', '/');
        $form = $crawler->selectButton('Envoyer mon message ↗')->form(['contact[name]' => 'Robot', 'contact[email]' => 'robot@example.test', 'contact[message]' => 'Un message suffisamment long pour être valide.', 'contact[website]' => 'https://spam.test']);
        $client->submit($form);
        self::assertResponseRedirects('/#contact', 303);
        self::assertEmailCount(0);
        for ($i = 0; $i < 5; ++$i) {
            $client->request('POST', '/', ['contact' => []]);
        }
        self::assertResponseStatusCodeSame(429);
        static::getContainer()->get('limiter.contact')->create('127.0.0.1')->reset();
    }

    public function testMailTransportFailureNeverDisplaysSuccess(): void
    {
        $client = static::createClient();
        static::getContainer()->get('limiter.contact')->create('127.0.0.1')->reset();
        static::getContainer()->set('mailer.mailer', new class implements \Symfony\Component\Mailer\MailerInterface {
            public function send(\Symfony\Component\Mime\RawMessage $message, ?\Symfony\Component\Mailer\Envelope $envelope = null): void
            {
                throw new \Symfony\Component\Mailer\Exception\TransportException('Échec SMTP de test');
            }
        });
        $crawler = $client->request('GET', '/');
        // Preserve the injected transport for this request only.
        $client->disableReboot();
        $form = $crawler->selectButton('Envoyer mon message ↗')->form(['contact[name]' => 'Nina', 'contact[email]' => 'nina@example.test', 'contact[message]' => 'Un message pour contrôler les erreurs de transport.']);
        $client->submit($form);
        self::assertResponseStatusCodeSame(503);
        self::assertSelectorTextContains('[role="alert"]', 'L’envoi a échoué');
        self::assertSelectorNotExists('.flash.success');
        static::getContainer()->get('limiter.contact')->create('127.0.0.1')->reset();
    }
}
