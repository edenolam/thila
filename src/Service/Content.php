<?php

namespace App\Service;

use App\Entity\Article;
use App\Entity\Section;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class Content
{
    /** @var array<string, Section>|null */
    private ?array $sections = null;

    public function __construct(private EntityManagerInterface $em, #[Autowire(env: 'bool:DEMO_MODE')] private bool $demoMode, #[Autowire('%kernel.environment%')] private string $environment)
    {
    }

    public function isDemo(): bool
    {
        return $this->demoMode && 'prod' !== $this->environment;
    }

    /** @return array<string, Section> */
    public function sections(): array
    {
        if (null !== $this->sections) {
            return $this->sections;
        }
        $this->sections = [];
        foreach ($this->em->getRepository(Section::class)->findAll() as $section) {
            $this->sections[$section->getCode()] = $section;
        }

        return $this->sections;
    }

    private function published(?string $category = null): QueryBuilder
    {
        $qb = $this->em->createQueryBuilder()->from(Article::class, 'a')->where('a.published = true')->andWhere('a.publishedAt <= :now')->setParameter('now', new \DateTimeImmutable());
        if (!$this->isDemo()) {
            $qb->andWhere('a.example = false');
        }
        if ($category) {
            $qb->andWhere('a.category = :category')->setParameter('category', $category);
        }

        return $qb;
    }

    /** @return list<Article> */
    public function articles(?string $category = null, int $page = 1, int $limit = 9): array
    {
        return $this->published($category)->select('a')->orderBy('a.publishedAt', 'DESC')->addOrderBy('a.id', 'DESC')->setFirstResult(($page - 1) * $limit)->setMaxResults($limit)->getQuery()->getResult();
    }

    public function countArticles(?string $category = null): int
    {
        return (int) $this->published($category)->select('COUNT(a.id)')->getQuery()->getSingleScalarResult();
    }

    public function findPublished(string $slug): ?Article
    {
        return $this->published()->select('a')->andWhere('a.slug = :slug')->setParameter('slug', $slug)->getQuery()->getOneOrNullResult();
    }
}
