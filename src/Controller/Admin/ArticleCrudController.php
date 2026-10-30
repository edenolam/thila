<?php

namespace App\Controller\Admin;

use App\Entity\Article;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Validator\Constraints\Image;

/** @extends AbstractCrudController<Article> */
final class ArticleCrudController extends AbstractCrudController
{
    public function __construct(#[Autowire(env: 'resolve:PUBLIC_DIR')] private string $publicDir)
    {
    }

    public static function getEntityFqcn(): string
    {
        return Article::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInSingular('article')->setEntityLabelInPlural('articles')->setDefaultSort(['publishedAt' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        $preview = Action::new('preview', 'Aperçu', 'fa fa-eye')->linkToRoute('admin_article_preview', fn (Article $article) => ['id' => $article->getId()])->setHtmlAttributes(['target' => '_blank', 'rel' => 'noopener']);

        return $actions->add(Crud::PAGE_INDEX, $preview)->add(Crud::PAGE_EDIT, $preview);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield TextField::new('title', 'Titre');
        yield SlugField::new('slug', 'Adresse de l’article')->setTargetFieldName('title');
        yield ChoiceField::new('category', 'Catégorie')->setChoices(array_combine(Article::CATEGORIES, Article::CATEGORIES));
        yield TextareaField::new('excerpt', 'Résumé')->hideOnIndex();
        yield TextEditorField::new('content', 'Contenu')->hideOnIndex();
        yield ImageField::new('image', 'Illustration')->setBasePath('/uploads/images')->setUploadDir($this->publicDir.'/uploads/images')->setUploadedFileNamePattern('[randomhash].[extension]')->setFileConstraints(new Image(maxSize: '5M', maxWidth: 5000, maxHeight: 5000, mimeTypes: ['image/jpeg', 'image/png', 'image/webp']))->setRequired(false)->hideOnIndex();
        yield TextField::new('imageAlt', 'Description de l’image')->hideOnIndex();
        yield BooleanField::new('example', 'Exemple de la maquette')->renderAsSwitch(false)->setHelp('Les exemples ne sont jamais visibles en production. Décochez uniquement après validation éditoriale.');
        yield BooleanField::new('published', 'Publié')->renderAsSwitch(false)->setHelp('Un article sans date ou daté dans le futur reste invisible.');
        yield DateTimeField::new('publishedAt', 'Date de publication')->setRequired(false);
    }

    public function persistEntity(EntityManagerInterface $em, mixed $entity): void
    {
        if ($entity->isPublished() && !$entity->getPublishedAt()) {
            $entity->setPublishedAt(new \DateTimeImmutable());
        }
        parent::persistEntity($em, $entity);
    }

    public function updateEntity(EntityManagerInterface $em, mixed $entity): void
    {
        if ($entity->isPublished() && !$entity->getPublishedAt()) {
            $entity->setPublishedAt(new \DateTimeImmutable());
        }
        parent::updateEntity($em, $entity);
    }
}
