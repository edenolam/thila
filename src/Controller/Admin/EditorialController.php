<?php

namespace App\Controller\Admin;

use App\Entity\Article;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class EditorialController extends AbstractController
{
    #[Route('/admin/apercu/article/{id}', name: 'admin_article_preview', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function preview(int $id, EntityManagerInterface $em): Response
    {
        $article = $em->find(Article::class, $id);
        if (!$article) {
            throw $this->createNotFoundException();
        }

        return $this->render('site/article.html.twig', ['article' => $article, 'preview' => true], new Response(headers: ['X-Robots-Tag' => 'noindex, nofollow', 'Cache-Control' => 'private, no-store']));
    }
}
