<?php

namespace App\Tests;

use App\Entity\Article;
use App\Entity\Section;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Field\FileFormField;

final class EditorialTest extends WebTestCase
{
    private function login(): \Symfony\Bundle\FrameworkBundle\KernelBrowser
    {
        $client = static::createClient();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $user = $em->getRepository(User::class)->findOneBy(['email' => 'editor@example.test']) ?? (new User())->setEmail('editor@example.test')->setPassword('tests-only');
        $em->persist($user);
        $em->flush();
        $client->loginUser($user);

        return $client;
    }

    public function testWriteUploadPreviewPublishModifyAndDeleteArticle(): void
    {
        $client = $this->login();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $existing = $em->getRepository(Article::class)->findOneBy(['slug' => 'parcours-editorial-test']);
        if ($existing) {
            $em->remove($existing);
            $em->flush();
        }
        $crawler = $client->request('GET', '/admin/article/new');
        $form = $crawler->filter('form[name="Article"]')->form([
            'Article[title]' => 'Un parcours éditorial complet', 'Article[slug]' => 'parcours-editorial-test',
            'Article[category]' => 'Accessibilité cognitive', 'Article[excerpt]' => 'Un résumé pour vérifier les cartes et le partage.',
            'Article[content]' => '<h1>Comprendre les besoins</h1><p>Un contenu rédigé dans l’administration.</p>',
            'Article[imageAlt]' => 'Illustration abstraite dans les tons bleus',
        ]);
        $file = $form['Article[image][file]'];
        self::assertInstanceOf(FileFormField::class, $file);
        $file->upload(dirname(__DIR__).'/public/assets/reference/entrepreneuriat.jpg');
        $client->submit($form);
        self::assertResponseRedirects();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $article = $em->getRepository(Article::class)->findOneBy(['slug' => 'parcours-editorial-test']);
        self::assertNotNull($article);
        self::assertFalse($article->isPublished());
        self::assertNotNull($article->getImage());
        $id = $article->getId();
        $uploaded = $article->getImage();
        self::assertFileExists(dirname(__DIR__).'/public/uploads/images/'.$uploaded);
        $client->request('GET', '/blog/parcours-editorial-test');
        self::assertResponseStatusCodeSame(404);
        $client->request('GET', '/admin/apercu/article/'.$id);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.preview-banner', 'Brouillon');
        self::assertResponseHeaderSame('X-Robots-Tag', 'noindex, nofollow');
        self::assertSelectorExists('.article-cover[alt="Illustration abstraite dans les tons bleus"]');
        $crawler = $client->request('GET', '/admin/article/'.$id.'/edit');
        $form = $crawler->filter('form[name="Article"]')->form(['Article[title]' => 'Article publié et modifié', 'Article[published]' => true]);
        $client->submit($form);
        self::assertResponseRedirects();
        $client->request('GET', '/blog/parcours-editorial-test');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Article publié et modifié');
        self::assertSelectorTextContains('.article-body h2', 'Comprendre les besoins');
        self::assertSelectorCount(1, 'h1');
        $client->request('GET', '/');
        self::assertSelectorTextContains('.article-grid', 'Article publié et modifié');
        $crawler = $client->request('GET', '/admin/article/'.$id.'/edit');
        $deleteForm = $crawler->filter('#action-confirmation-form');
        self::assertCount(1, $deleteForm);
        $client->request('POST', '/admin/article/'.$id.'/delete', $deleteForm->form()->getPhpValues());
        self::assertResponseRedirects();
        $client->request('GET', '/blog/parcours-editorial-test');
        self::assertResponseStatusCodeSame(404);
        @unlink(dirname(__DIR__).'/public/uploads/images/'.$uploaded);
    }

    public function testContentIsEditableAndGuideIsProtected(): void
    {
        $client = $this->login();
        $section = static::getContainer()->get(EntityManagerInterface::class)->getRepository(Section::class)->findOneBy(['code' => 'journal']);
        $original = $section->getTitle();
        $id = $section->getId();
        $crawler = $client->request('GET', '/admin/section/'.$id.'/edit');
        $form = $crawler->filter('form[name="Section"]')->form(['Section[title]' => 'Un journal modifié sans coder']);
        $client->submit($form);
        self::assertResponseRedirects();
        $client->request('GET', '/');
        self::assertSelectorTextContains('#journal-title', 'Un journal modifié sans coder');
        $crawler = $client->request('GET', '/admin/section/'.$id.'/edit');
        $client->submit($crawler->filter('form[name="Section"]')->form(['Section[title]' => $original]));
        self::assertResponseRedirects();
        $client->request('GET', '/admin/guide');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h2', 'Rédiger un article');
        $client->getCookieJar()->clear();
        $client->request('GET', '/admin/guide');
        self::assertResponseRedirects('/connexion');
    }

    public function testExamplesAndDraftsAreExcludedFromPublicSeoAndLastThreeAreOrdered(): void
    {
        $client = static::createClient();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        foreach ($em->getRepository(Article::class)->findAll() as $old) {
            $em->remove($old);
        } $em->flush();
        for ($i = 0; $i < 5; ++$i) {
            $article = (new Article())->setTitle('Article chronologique '.$i)->setSlug('chronologie-'.$i)->setExcerpt('Résumé de test')->setContent('<p>Contenu de test.</p>')->setPublished(true)->setPublishedAt(new \DateTimeImmutable('-'.($i + 1).' days'));
            $em->persist($article);
        }
        $example = (new Article())->setTitle('Exemple masqué')->setSlug('exemple-masque')->setExcerpt('Résumé de test')->setContent('<p>Exemple.</p>')->setExample(true)->setPublished(true)->setPublishedAt(new \DateTimeImmutable('-1 minute'));
        $em->persist($example);
        $em->flush();
        $client->request('GET', '/');
        self::assertSelectorCount(3, '.article-card');
        self::assertSelectorTextContains('.article-card:first-child', 'Article chronologique 0');
        self::assertSelectorTextNotContains('.article-grid', 'chronologique 3');
        self::assertSelectorTextNotContains('.article-grid', 'Exemple masqué');
        $client->request('GET', '/blog/exemple-masque');
        self::assertResponseStatusCodeSame(404);
        $crawler = $client->request('GET', '/sitemap.xml');
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/xml; charset=UTF-8');
        self::assertStringNotContainsString('exemple-masque', $client->getResponse()->getContent());
        self::assertStringContainsString('/blog/chronologie-0', $client->getResponse()->getContent());
        $client->request('GET', '/blog?page=2');
        self::assertResponseStatusCodeSame(404);
        $client->request('GET', '/blog');
        self::assertSelectorNotExists('.pagination');
    }

    public function testUploadedImageRequiresDescriptionAndRejectsNonImage(): void
    {
        $client = $this->login();
        foreach ([['entrepreneuriat.jpg', 'public/assets/reference/entrepreneuriat.jpg', ''], ['site.js', 'public/assets/site.js', 'Une description']] as $index => [$filename, $path, $alt]) {
            $crawler = $client->request('GET', '/admin/article/new');
            $form = $crawler->filter('form[name="Article"]')->form(['Article[title]' => 'Image invalide '.$index, 'Article[slug]' => 'image-invalide-'.$index, 'Article[excerpt]' => 'Résumé de contrôle des illustrations.', 'Article[content]' => '<p>Contenu éditorial.</p>', 'Article[imageAlt]' => $alt]);
            $file = $form['Article[image][file]'];
            self::assertInstanceOf(FileFormField::class, $file);
            $file->upload(dirname(__DIR__).'/'.$path);
            $crawler = $client->submit($form);
            self::assertFalse($client->getResponse()->isRedirect());
            self::assertSelectorExists('.invalid-feedback');
            self::assertNull(static::getContainer()->get(EntityManagerInterface::class)->getRepository(Article::class)->findOneBy(['slug' => 'image-invalide-'.$index]));
        }
    }

    public function testExactlyNineArticlesDoNotLinkToEmptySecondPage(): void
    {
        $client = static::createClient();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        foreach ($em->getRepository(Article::class)->findAll() as $article) {
            $em->remove($article);
        } $em->flush();
        for ($i = 0; $i < 9; ++$i) {
            $em->persist((new Article())->setTitle('Pagination '.$i)->setSlug('pagination-'.$i)->setExcerpt('Résumé de pagination')->setContent('<p>Contenu.</p>')->setPublished(true)->setPublishedAt(new \DateTimeImmutable('-1 day')));
        } $em->flush();
        $client->request('GET', '/blog');
        self::assertSelectorCount(9, '.article-card');
        self::assertSelectorNotExists('.pagination');
        $client->request('GET', '/blog?page=2');
        self::assertResponseStatusCodeSame(404);
    }
}
