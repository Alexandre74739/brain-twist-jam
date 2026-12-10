<?php

namespace App\Form;

use App\Entity\Equipe;
use App\Equipe\Specialite;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class EquipeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, [
                'label' => 'Nom de l\'équipe',
                'help' => 'Il sera affiché sur la page des équipes et au classement.',
                'attr' => ['maxlength' => 40, 'autocomplete' => 'off'],
            ])
            ->add('recrute', CheckboxType::class, [
                'label' => 'On recrute : l\'équipe cherche encore des membres',
                'required' => false,
            ])
            ->add('specialitesRecherchees', EnumType::class, [
                'class' => Specialite::class,
                'label' => 'Profils recherchés',
                'choice_label' => static fn (Specialite $specialite) => $specialite->libelle(),
                'multiple' => true,
                'expanded' => true,
                'required' => false,
            ])
            ->add('lienItch', UrlType::class, [
                'label' => 'Page itch.io',
                'help' => 'Le lien vers la page de votre jeu ou de votre équipe sur itch.io.',
                'required' => false,
                'default_protocol' => 'https',
                'attr' => ['placeholder' => 'https://ton-equipe.itch.io/ton-jeu', 'inputmode' => 'url'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Equipe::class,
            'csrf_message' => 'Ta session a expiré. Recharge la page et réessaie.',
        ]);
    }
}
