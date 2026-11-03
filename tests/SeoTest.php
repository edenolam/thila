<?php

namespace App\Tests;

use App\Entity\Article;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class SeoTest extends WebTestCase
{
    public function testThreeServicePagesAreLinkedAndListedInSitemap(): void
    {
        $client = static::createClient();
        $paths = [
            '/accompagnement-entrepreneurs-neurodivergents',
            '/ateliers-neurodiversite-accessibilite-cognitive',
            '/conferences-neurodiversite-entrepreneuriat-inclusif',
        ];
        $client->request('GET', '/');
        foreach ($paths as $path) {
            self::assertSelectorExists('#offres a[href="'.$path.'"]');
        }
        $titles = [];
        foreach ($paths as $path) {
            $crawler = $client->request('GET', $path);
            self::assertResponseIsSuccessful();
            self::assertSelectorCount(1, 'h1');
            self::assertSelectorCount(2, '.service-links a');
            self::assertSelectorExists('.service-page a[href="/#contact"]');
            self::assertSelectorExists('link[rel="canonical"][href="http://localhost'.$path.'"]');
            self::assertStringContainsString('France', $crawler->filter('meta[name="description"]')->attr('content'));
            $titles[] = $crawler->filter('title')->text();
        }
        self::assertCount(3, array_unique($titles));
        $client->request('GET', '/sitemap.xml');
        foreach ($paths as $path) {
            self::assertStringContainsString('http://localhost'.$path, $client->getResponse()->getContent());
        }
    }

    public function testHomepageStructuredDataAndLoginIndexing(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/');
        self::assertResponseIsSuccessful();
        $data = json_decode($crawler->filter('script[type="application/ld+json"]')->text(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('Organization', $data['@graph'][0]['@type']);
        self::assertSame('THILA', $data['@graph'][0]['name']);
        self::assertSame('http://localhost/', $data['@graph'][0]['url']);
        self::assertSame('WebSite', $data['@graph'][1]['@type']);
        self::assertSelectorExists('meta[property="og:image"][content^="http://localhost/"]');
        self::assertSelectorExists('meta[name="twitter:image"]');

        $client->request('GET', '/connexion');
        self::assertSelectorExists('meta[name="robots"][content="noindex,nofollow"]');
        $client->request('GET', '/robots.txt');
        self::assertStringNotContainsString('Disallow: /connexion', $client->getResponse()->getContent());
        self::assertStringContainsString('Sitemap: http://localhost/sitemap.xml', $client->getResponse()->getContent());
    }

    public function testFilteredPaginationHasItsOwnCanonicalUrl(): void
    {
        $client = static::createClient();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $slugs = [];
        try {
            for ($i = 0; $i < 10; ++$i) {
                $slug = 'seo-pagination-'.bin2hex(random_bytes(6));
                $slugs[] = $slug;
                $em->persist((new Article())->setSlug($slug)->setTitle('Article SEO '.$i)->setCategory('Accessibilité cognitive')->setExcerpt('Résumé de pagination.')->setContent('<p>Contenu.</p>')->setPublished(true)->setPublishedAt(new \DateTimeImmutable('-10 days')));
            }
            $em->flush();
            $crawler = $client->request('GET', '/blog?categorie=Accessibilit%C3%A9%20cognitive&page=2&utm_source=test');
            self::assertResponseIsSuccessful();
            $canonical = $crawler->filter('link[rel="canonical"]')->attr('href');
            self::assertNotNull($canonical);
            parse_str(parse_url($canonical, PHP_URL_QUERY) ?? '', $query);
            self::assertSame(['categorie' => 'Accessibilité cognitive', 'page' => '2'], $query);
            self::assertSelectorTextContains('title', 'Accessibilité cognitive | Blog THILA — Page 2');
            self::assertSame($canonical, $crawler->filter('meta[property="og:url"]')->attr('content'));
            self::assertStringContainsString('accessibilité cognitive', $crawler->filter('meta[name="description"]')->attr('content'));
        } finally {
            $em = static::getContainer()->get(EntityManagerInterface::class);
            foreach ($em->getRepository(Article::class)->findBy(['slug' => $slugs]) as $article) {
                $em->remove($article);
            }
            $em->flush();
        }
    }

    public function testArticleStructuredDataCannotInjectHtml(): void
    {
        $client = static::createClient();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $slug = 'seo-article-'.bin2hex(random_bytes(6));
        $title = 'Un titre </script><script>alert("test")</script>';
        $article = (new Article())->setSlug($slug)->setTitle($title)->setExcerpt('Un résumé éditorial.')->setContent('<p>Un article.</p>')->setPublished(true)->setPublishedAt(new \DateTimeImmutable('-1 day'));
        $em->persist($article);
        $em->flush();
        try {
            $crawler = $client->request('GET', '/blog/'.$slug);
            self::assertResponseIsSuccessful();
            self::assertSame(2, $crawler->filter('script')->count());
            $data = json_decode($crawler->filter('script[type="application/ld+json"]')->text(), true, flags: JSON_THROW_ON_ERROR);
            self::assertSame($title, $data['@graph'][0]['headline']);
            self::assertSame('BlogPosting', $data['@graph'][0]['@type']);
            self::assertSame('http://localhost/blog/'.$slug, $data['@graph'][0]['mainEntityOfPage']);
            self::assertArrayHasKey('datePublished', $data['@graph'][0]);
            self::assertArrayNotHasKey('dateModified', $data['@graph'][0]);
            self::assertArrayNotHasKey('author', $data['@graph'][0]);
            self::assertSame('BreadcrumbList', $data['@graph'][1]['@type']);
            self::assertCount(3, $data['@graph'][1]['itemListElement']);
        } finally {
            $em = static::getContainer()->get(EntityManagerInterface::class);
            $article = $em->getRepository(Article::class)->findOneBy(['slug' => $slug]);
            if ($article) {
                $em->remove($article);
                $em->flush();
            }
        }
    }
}
