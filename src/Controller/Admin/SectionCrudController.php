<?php

namespace App\Controller\Admin;

use App\Entity\Section;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Asset;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ColorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\Extension\Core\Type\TextType;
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

    public function configureAssets(Assets $assets): Assets
    {
        return $assets->addJsFile(Asset::new('assets/admin-colors.js')->onlyOnForms());
    }

    public function configureFields(string $pageName): iterable
    {
        $section = $this->getContext()?->getEntity()?->getInstance();
        yield TextField::new('code', 'Emplacement')->formatValue(fn ($value) => self::LABELS[$value] ?? $value)->hideOnForm();
        yield TextField::new('title', 'Titre');
        yield TextField::new('eyebrow', 'Petit titre au-dessus')->setRequired(false)->hideOnIndex();
        yield TextareaField::new('intro', 'Introduction / sous-titre')->setRequired(false)->hideOnIndex();
        yield TextEditorField::new('content', 'Texte')->setRequired(false)->hideOnIndex();
        yield TextField::new('buttonLabel', 'Texte du bouton')->setRequired(false)->hideOnIndex();
        yield TextField::new('secondaryButtonLabel', 'Texte du second bouton')->setRequired(false)->hideOnIndex();
        if ($section && !in_array($section->getCode(), ['seo', 'founder'], true)) {
            yield ColorField::new('textColor', 'Couleur du texte')->setRequired(false)->setFormType(TextType::class)->setFormTypeOption('attr', ['data-color-setting' => 'true', 'placeholder' => '#RRGGBB'])->hideOnIndex()->setHelp('Laissez vide pour retrouver la couleur d’origine. Choisissez une couleur lisible sur le fond. Les boutons et blocs indépendants conservent leurs propres couleurs.');
            yield ColorField::new('backgroundColor', 'Couleur du fond')->setRequired(false)->setFormType(TextType::class)->setFormTypeOption('attr', ['data-color-setting' => 'true', 'placeholder' => '#RRGGBB'])->hideOnIndex()->setHelp('Laissez vide pour retrouver le fond d’origine.');
        }
        if (!$section || in_array($section->getCode(), ['hero', 'story', 'entrepreneurs', 'structures', 'organizations', 'service_accompaniment', 'service_workshops', 'service_conferences'], true)) {
            yield ImageField::new('image', 'Photo ou illustration')->setBasePath('/uploads/images')->setUploadDir($this->publicDir.'/uploads/images')->setUploadedFileNamePattern('[randomhash].[extension]')->setFileConstraints(new Image(maxSize: '5M', maxWidth: 5000, maxHeight: 5000, mimeTypes: ['image/jpeg', 'image/png', 'image/webp']))->setRequired(false)->hideOnIndex();
            yield TextField::new('imageAlt', 'Description de la photo')->setRequired(false)->setHelp('Décrivez brièvement l’image pour les visiteurs utilisant un lecteur d’écran.')->hideOnIndex();
        }
    }
}
