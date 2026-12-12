<?php

namespace App\Form;

use App\Entity\EvenementPlanning;
use App\Planning\TypeEvenement;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class EvenementPlanningType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $dates = [
            'date_widget' => 'single_text',
            'time_widget' => 'single_text',
            'input' => 'datetime_immutable',
            'invalid_message' => 'Indique une date et une heure valides.',
            'model_timezone' => 'UTC',
            'view_timezone' => 'Europe/Paris',
        ];

        if (!$options['proposition']) {
            $builder->add('type', EnumType::class, [
                'class' => TypeEvenement::class,
                'label' => 'Type',
                'choice_label' => static fn (TypeEvenement $type) => $type->libelle(),
                'expanded' => true,
                'help' => 'Un twist reste caché aux participants jusqu\'à son heure de début.',
            ]);
        }

        $builder
            ->add('titre', TextType::class, [
                'label' => 'Titre',
                'attr' => ['maxlength' => 80, 'autocomplete' => 'off'],
            ])
            ->add('debutLe', DateTimeType::class, $dates + [
                'label' => 'Début',
            ])
            ->add('finLe', DateTimeType::class, $dates + [
                'label' => 'Fin',
                'help' => 'Facultative : laisse vide pour un événement ponctuel.',
                'required' => false,
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Infos',
                'help' => 'Ce que les participants doivent savoir : lieu, lien, consignes…',
                'required' => false,
                'attr' => ['rows' => 4, 'maxlength' => 2000],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => EvenementPlanning::class,
            'csrf_message' => 'Ta session a expiré. Recharge la page et réessaie.',
            'proposition' => false,
        ]);
        $resolver->setAllowedTypes('proposition', 'bool');
    }
}
