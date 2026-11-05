<?php

namespace App\Controller;

use App\Entity\Article;
use App\Form\ContactType;
use App\Service\Content;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;

final class SiteController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET', 'POST'])]
    public function home(Request $request, Content $content, MailerInterface $mailer,
        #[Autowire(service: 'limiter.contact')] RateLimiterFactory $limiter,
        #[Autowire(env: 'bool:CONTACT_ENABLED')] bool $enabled,
        #[Autowire(env: 'CONTACT_FROM')] string $from,
        #[Autowire(env: 'CONTACT_TO')] string $to, LoggerInterface $logger,
        #[Autowire(env: 'resolve:PUBLIC_DIR')] string $publicDir): Response
    {
        $form = $this->createForm(ContactType::class);
        $form->handleRequest($request);
        $status = 200;
        if ($form->isSubmitted()) {
            if (!$limiter->create($request->getClientIp() ?? 'unknown')->consume()->isAccepted()) {
                $this->addFlash('error', 'Trop de tentatives. Merci de réessayer dans quinze minutes.');
                $status = 429;
            } elseif ($form->isValid()) {
                $data = $form->getData();
                if ($data['website']) {
                    return $this->redirectToRoute('app_home', ['_fragment' => 'contact'], 303);
                }
                if (!$enabled) {
                    $this->addFlash('error', 'Le formulaire est en cours de configuration. Aucun message n’a été envoyé.');
                    $status = 503;
                } else {
                    try {
                        $mailer->send((new Email())->from($from)->to($to)->replyTo($data['email'])
                            ->subject('THILA — nouvelle prise de contact')
                            ->embedFromPath($publicDir.'/assets/brand/thila-header.png', 'thila-logo', 'image/png')
                            ->html($this->renderView('emails/contact.html.twig', ['contact' => $data]))
                            ->text("Nom : {$data['name']}\nE-mail : {$data['email']}\nStructure : {$data['organization']}\n\n{$data['message']}"));
                        $this->addFlash('success', 'Merci pour votre message. Nous vous répondrons prochainement.');

                        return $this->redirectToRoute('app_home', ['_fragment' => 'contact'], 303);
                    } catch (TransportExceptionInterface $e) {
                        $logger->error('Échec de l’envoi du formulaire de contact.', ['exception' => $e]);
                        $this->addFlash('error', 'L’envoi a échoué. Merci de réessayer un peu plus tard.');
                        $status = 503;
                    }
                }
            } else {
                $status = 422;
            }
        }

        return $this->render('site/home.html.twig', ['sections' => $content->sections(), 'articles' => $content->articles(limit: 3), 'contact' => $form], new Response(status: $status));
    }

    #[Route('/accompagnement-entrepreneurs-neurodivergents', name: 'app_accompaniment', methods: ['GET'])]
    #[Route('/ateliers-neurodiversite-accessibilite-cognitive', name: 'app_workshops', methods: ['GET'])]
    #[Route('/conferences-neurodiversite-entrepreneuriat-inclusif', name: 'app_conferences', methods: ['GET'])]
    public function service(Request $request, Content $content): Response
    {
        $code = match ($request->attributes->get('_route')) {
            'app_accompaniment' => 'service_accompaniment',
            'app_workshops' => 'service_workshops',
            default => 'service_conferences',
        };
        $section = $content->sections()[$code] ?? null;
        if (!$section) {
            throw $this->createNotFoundException();
        }

        return $this->render('site/service.html.twig', ['section' => $section]);
    }

    #[Route('/blog', name: 'app_blog', methods: ['GET'])]
    public function blog(Request $request, Content $content): Response
    {
        $category = $request->query->getString('categorie');
        $categories = Article::CATEGORIES;
        if ($category && !in_array($category, $categories, true)) {
            throw $this->createNotFoundException();
        }
        $page = max(1, $request->query->getInt('page', 1));
        $pages = max(1, (int) ceil($content->countArticles($category ?: null) / 9));
        if ($page > $pages) {
            throw $this->createNotFoundException();
        }
        $articles = $content->articles($category ?: null, $page, 9);
        $sections = $content->sections();

        return $this->render('site/blog.html.twig', compact('articles', 'categories', 'category', 'page', 'pages', 'sections'));
    }

    #[Route('/blog/{slug}', name: 'app_article', methods: ['GET'])]
    public function article(string $slug, Content $content): Response
    {
        $article = $content->findPublished($slug);
        if (!$article) {
            throw $this->createNotFoundException();
        }

        return $this->render('site/article.html.twig', compact('article'));
    }

    #[Route('/mentions-legales', name: 'app_legal', methods: ['GET'])]
    #[Route('/confidentialite', name: 'app_privacy', methods: ['GET'])]
    public function legal(Request $request, Content $content): Response
    {
        $key = 'app_legal' === $request->attributes->get('_route') ? 'legal' : 'privacy';

        return $this->render('site/legal.html.twig', ['section' => $content->sections()[$key] ?? null]);
    }

    #[Route('/robots.txt', name: 'app_robots', methods: ['GET'])]
    public function robots(Content $content): Response
    {
        $body = $content->isDemo() ? "User-agent: *\nDisallow: /\n" : "User-agent: *\nDisallow: /admin\nSitemap: ".$this->generateUrl('app_sitemap', [], 0)."\n";

        return new Response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    #[Route('/sitemap.xml', name: 'app_sitemap', methods: ['GET'])]
    public function sitemap(Content $content): Response
    {
        return $this->render('site/sitemap.xml.twig', ['articles' => $content->articles(limit: 10000)], new Response(headers: ['Content-Type' => 'application/xml; charset=UTF-8']));
    }
}
