<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

final class MessageEquipeType extends AbstractType
{
    public const int LONGUEUR_MAX = 1000;

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('contenu', TextareaType::class, [
            'label' => 'Ton message',
            'attr' => ['maxlength' => self::LONGUEUR_MAX, 'rows' => 2, 'placeholder' => 'Écris à ton équipe…'],
            'constraints' => [
                new NotBlank(message: 'Ton message est vide.'),
                new Length(max: self::LONGUEUR_MAX, maxMessage: 'Ton message doit faire au plus {{ limit }} caractères.'),
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'csrf_message' => 'Ta session a expiré. Recharge la page et réessaie.',
        ]);
    }
}
