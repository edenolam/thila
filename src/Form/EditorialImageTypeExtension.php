<?php

namespace App\Form;

use App\Entity\Article;
use App\Entity\Section;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\CrudFormType;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;

final class EditorialImageTypeExtension extends AbstractTypeExtension
{
    public static function getExtendedTypes(): iterable
    {
        return [CrudFormType::class];
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addEventListener(FormEvents::POST_SUBMIT, static function (FormEvent $event): void {
            $form = $event->getForm();
            $entity = $form->getData();
            if (!$entity instanceof Article && !$entity instanceof Section) {
                return;
            }
            if (!$form->has('image') || !$form->has('imageAlt')) {
                return;
            }
            $image = $form->get('image');
            $uploaded = $image->has('file') && $image->get('file')->getData();
            $deleted = $image->has('delete') && $image->get('delete')->getData();
            if (($uploaded || ($entity->getImage() && !$deleted)) && !trim($entity->getImageAlt())) {
                $form->get('imageAlt')->addError(new FormError('Décrivez l’image pour les personnes qui ne peuvent pas la voir.'));
            }
        });
    }
}
