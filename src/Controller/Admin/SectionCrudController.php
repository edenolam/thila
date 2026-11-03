<?php

namespace App\Controller\Admin;

use App\Entity\Section;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Validator\Constraints\Image;

/** @extends AbstractCrudController<Section> */
final class SectionCrudController extends AbstractCrudController
{
    private const LABELS = ['hero' => 'Accueil · introduction et photo', 'vision' => 'Notre vision', 'vision_quote' => 'Notre vision · citation', 'values' => 'Accueil · les trois valeurs', 'offers' => 'Nos offres · introduction', 'entrepreneurs' => 'Offre · entrepreneurs', 'structures' => 'Offre · structures', 'organizations' => 'Offre · organisations', 'approach' => 'Notre approche · introduction', 'understand' => 'Approche · comprendre', 'reframe' => 'Approche · repenser', 'create' => 'Approche · créer', 'story' => 'Notre histoire · texte et portrait', 'founder' => 'Notre histoire · signature', 'journal' => 'Accueil · introduction du blog', 'blog' => 'Page Blog · introduction', 'footer' => 'Pied de page', 'service_accompaniment' => 'Page · accompagnements', 'service_workshops' => 'Page · ateliers', 'service_conferences' => 'Page · conférences', 'seo' => 'Référencement · titre et description', 'legal' => 'Mentions légales', 'privacy' => 'Confidentialité'];

    public function __construct(#[Autowire(env: 'resolve:PUBLIC_DIR')] private string $publicDir)
    {
    }

    public static function getEntityFqcn(): string
    {
        return Section::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInPlural('contenus du site')->setEntityLabelInSingular('contenu')->setSearchFields(['title', 'code', 'intro'])->setDefaultSort(['code' => 'ASC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::NEW, Action::DELETE, Action::BATCH_DELETE);
    }

    public function configureFields(string $pageName): iterable
    {
        $section = $this->getContext()?->getEntity()?->getInstance();
        yield TextField::new('code', 'Emplacement')->formatValue(fn ($value) => self::LABELS[$value] ?? $value)->hideOnForm();
        yield TextField::new('title', 'Titre');
        yield TextField::new('eyebrow', 'Petit titre au-dessus')->hideOnIndex();
        yield TextareaField::new('intro', 'Introduction / sous-titre')->hideOnIndex();
        yield TextEditorField::new('content', 'Texte')->hideOnIndex();
        yield TextField::new('buttonLabel', 'Texte du bouton')->hideOnIndex();
        yield TextField::new('secondaryButtonLabel', 'Texte du second bouton')->hideOnIndex();
        if (!$section || in_array($section->getCode(), ['hero', 'story'], true)) {
            yield ImageField::new('image', 'Photo')->setBasePath('/uploads/images')->setUploadDir($this->publicDir.'/uploads/images')->setUploadedFileNamePattern('[randomhash].[extension]')->setFileConstraints(new Image(maxSize: '5M', maxWidth: 5000, maxHeight: 5000, mimeTypes: ['image/jpeg', 'image/png', 'image/webp']))->setRequired(false)->hideOnIndex();
            yield TextField::new('imageAlt', 'Description de la photo')->setHelp('Décrivez brièvement l’image pour les visiteurs utilisant un lecteur d’écran.')->hideOnIndex();
        }
    }
}
