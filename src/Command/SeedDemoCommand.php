<?php

namespace App\Command;

use App\Entity\Article;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:seed-demo', description: 'Installer les trois exemples éditoriaux de la maquette (hors production).')]
final class SeedDemoCommand extends Command
{
    public function __construct(private EntityManagerInterface $em, #[Autowire('%kernel.environment%')] private string $environment, #[Autowire('%kernel.project_dir%')] private string $projectDir)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ('prod' === $this->environment) {
            $output->writeln('Les exemples sont réservés à la démonstration locale.');

            return Command::FAILURE;
        }
        $count = 0;
        foreach (json_decode(file_get_contents($this->projectDir.'/config/demo-articles.json'), true, flags: JSON_THROW_ON_ERROR) as $index => $row) {
            if ($this->em->getRepository(Article::class)->findOneBy(['slug' => $row['slug']])) {
                continue;
            }
            $article = (new Article())->setTitle($row['title'])->setSlug($row['slug'])->setCategory($row['category'])->setExcerpt($row['excerpt'])->setContent($row['content'])->setExample(true)->setPublished(true)->setPublishedAt(new \DateTimeImmutable('2026-10-'.(23 - $index).' 10:00:00'));
            $this->em->persist($article);
            ++$count;
        }
        $this->em->flush();
        $output->writeln("$count exemples ajoutés. Ils sont exclus du site en production.");

        return Command::SUCCESS;
    }
}
