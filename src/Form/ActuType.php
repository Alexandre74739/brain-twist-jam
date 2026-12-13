<?php

namespace App\Form;

use App\Entity\Actu;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ActuType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('titre', TextType::class, [
                'label' => 'Titre',
                'help' => 'Court et parlant : c\'est la première chose qu\'on lit.',
                'attr' => ['maxlength' => 120, 'autocomplete' => 'off', 'placeholder' => 'Le jury est au complet'],
            ])
            ->add('contenu', TextareaType::class, [
                'label' => 'Texte',
                'help' => 'Les premières lignes s\'affichent sur la carte, le texte complet s\'ouvre au clic. Saute une ligne pour un nouveau paragraphe.',
                'attr' => ['rows' => 9, 'maxlength' => 5000, 'placeholder' => 'Ce que les participants doivent savoir, en quelques phrases.'],
            ])
            ->add('publieeLe', DateTimeType::class, [
                'label' => 'Date de publication',
                'help' => $options['validation']
                    ? 'Elle apparaît dans le fil à cette date, une fois validée par un admin. Si la date est passée au moment de la validation, elle sort tout de suite.'
                    : 'Garde la date du jour pour publier tout de suite, ou choisis une date à venir pour la programmer.',
                'date_widget' => 'single_text',
                'time_widget' => 'single_text',
                'input' => 'datetime_immutable',
                'invalid_message' => 'Indique une date et une heure valides.',
                'model_timezone' => 'UTC',
                'view_timezone' => 'Europe/Paris',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Actu::class,
            'csrf_message' => 'Ta session a expiré. Recharge la page et réessaie.',
            'validation' => false,
        ]);
        $resolver->setAllowedTypes('validation', 'bool');
    }
}
