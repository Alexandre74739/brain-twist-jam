<?php

namespace App\Form;

use App\Entity\Edition;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class EditionType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if ($options['creation']) {
            $builder->add('annee', IntegerType::class, [
                'label' => 'Année',
                'mapped' => false,
                'attr' => ['min' => 2026, 'max' => 2100, 'inputmode' => 'numeric'],
                'constraints' => [
                    new Assert\NotBlank(message: 'Indique l\'année de l\'édition.'),
                    new Assert\Range(notInRangeMessage: 'L\'année doit être comprise entre {{ min }} et {{ max }}.', min: 2026, max: 2100),
                ],
            ]);
        }

        $builder
            ->add('theme', TextType::class, [
                'label' => 'Thème',
                'help' => 'Il reste secret pour les participants jusqu\'à la date de révélation.',
                'required' => false,
                'attr' => ['maxlength' => 80, 'autocomplete' => 'off'],
            ])
            ->add('themeReveleLe', DateTimeType::class, [
                'label' => 'Révélation du thème',
                'help' => 'Heure de Paris. Sans date, le thème reste caché.',
                'required' => false,
                'date_widget' => 'single_text',
                'time_widget' => 'single_text',
                'input' => 'datetime_immutable',
                'invalid_message' => 'Indique une date et une heure valides.',
                'model_timezone' => 'UTC',
                'view_timezone' => 'Europe/Paris',
            ])
            ->add('renduLe', DateTimeType::class, $this->date('Fin du rendu', 'Fin de la création : la phase de votes du jury commence.'))
            ->add('resultatsLe', DateTimeType::class, $this->date('Annonce des résultats', 'Fin des votes du jury et annonce du podium.'))
        ;
    }

    private function date(string $libelle, string $aide): array
    {
        return [
            'label' => $libelle,
            'help' => $aide.' Heure de Paris.',
            'required' => false,
            'date_widget' => 'single_text',
            'time_widget' => 'single_text',
            'input' => 'datetime_immutable',
            'invalid_message' => 'Indique une date et une heure valides.',
            'model_timezone' => 'UTC',
            'view_timezone' => 'Europe/Paris',
        ];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Edition::class,
            'creation' => false,
            'empty_data' => static fn (FormInterface $formulaire) => new Edition((int) $formulaire->get('annee')->getData()),
            'csrf_message' => 'Ta session a expiré. Recharge la page et réessaie.',
        ]);
        $resolver->setAllowedTypes('creation', 'bool');
    }
}
