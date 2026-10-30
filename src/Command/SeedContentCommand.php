<?php

namespace App\Command;

use App\Entity\Section;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:seed-content', description: 'Initialiser les contenus ; préserver les modifications éditoriales.')]
final class SeedContentCommand extends Command
{
    public function __construct(private EntityManagerInterface $em, #[Autowire('%kernel.project_dir%')] private string $projectDir)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('update-defaults', null, InputOption::VALUE_NONE, 'Actualiser les anciens textes par défaut sans toucher aux textes personnalisés.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $count = 0;
        $updated = 0;
        $previous = [];
        foreach (json_decode(file_get_contents($this->projectDir.'/config/content-previous.json'), true, flags: JSON_THROW_ON_ERROR) as $row) {
            $previous[$row[0]] = $row;
        }
        foreach (json_decode(file_get_contents($this->projectDir.'/config/content.json'), true, flags: JSON_THROW_ON_ERROR) as $row) {
            [$code, $title, $intro, $content] = $row;
            $section = $this->em->getRepository(Section::class)->findOneBy(['code' => $code]);
            if (!$section) {
                $section = (new Section())->setCode($code)->setTitle($title)->setIntro($intro)->setContent($content);
                $this->em->persist($section);
                ++$count;
            } elseif ($input->getOption('update-defaults') && isset($previous[$code])) {
                foreach ([1 => 'Title', 2 => 'Intro', 3 => 'Content'] as $index => $property) {
                    if ($section->{'get'.$property}() === $previous[$code][$index] && $row[$index] !== $previous[$code][$index]) {
                        $section->{'set'.$property}($row[$index]);
                        ++$updated;
                    }
                }
            }
            if (!$input->getOption('update-defaults') && null !== $section->getId()) {
                continue;
            }
            foreach ([4 => 'Eyebrow', 5 => 'ButtonLabel', 6 => 'SecondaryButtonLabel'] as $index => $property) {
                if (!$section->{'get'.$property}() && isset($row[$index])) {
                    $section->{'set'.$property}($row[$index]);
                }
            }
        }
        $this->em->flush();
        $output->writeln("$count contenus ajoutés ; $updated textes par défaut actualisés.");

        return Command::SUCCESS;
    }
}
