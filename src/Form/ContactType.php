<?php
namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\Extension\Core\Type\{TextType, EmailType, TextareaType, SubmitType};
use Symfony\Component\Validator\Constraints as Assert;

final class ContactType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'Votre nom', 'attr' => ['autocomplete' => 'name', 'placeholder' => 'Nom et prénom'], 'constraints' => [new Assert\NotBlank(), new Assert\Length(max: 120)]])
            ->add('email', EmailType::class, ['label' => 'Votre adresse e-mail', 'attr' => ['autocomplete' => 'email', 'placeholder' => 'nom@exemple.fr'], 'constraints' => [new Assert\NotBlank(), new Assert\Email(), new Assert\Length(max: 180)]])
            ->add('organization', TextType::class, ['label' => 'Votre structure (facultatif)', 'required' => false, 'attr' => ['autocomplete' => 'organization', 'placeholder' => 'Entreprise, association, indépendant…'], 'constraints' => [new Assert\Length(max: 180)]])
            ->add('message', TextareaType::class, ['label' => 'Votre message', 'attr' => ['rows' => 5, 'placeholder' => 'Parlez-nous de votre projet…'], 'constraints' => [new Assert\NotBlank(), new Assert\Length(min: 20, max: 5000)]])
            ->add('website', TextType::class, ['required' => false, 'label' => 'Laisser ce champ vide', 'attr' => ['tabindex' => '-1', 'autocomplete' => 'off'], 'row_attr' => ['class' => 'honeypot']])
            ->add('send', SubmitType::class, ['label' => 'Envoyer mon message ↗']);
    }
}
