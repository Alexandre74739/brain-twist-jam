<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

final class CommentaireEquipeType extends AbstractType
{
    public const int LONGUEUR_MAX = 1000;

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('contenu', TextareaType::class, [
            'label' => 'Ton commentaire',
            'attr' => ['maxlength' => self::LONGUEUR_MAX, 'rows' => 3, 'placeholder' => 'Ce que tu as pensé du jeu…'],
            'constraints' => [
                new NotBlank(message: 'Ton commentaire est vide.'),
                new Length(max: self::LONGUEUR_MAX, maxMessage: 'Ton commentaire doit faire au plus {{ limit }} caractères.'),
            ],
        ]);
        $builder->add('repondA', HiddenType::class, ['mapped' => false, 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'csrf_message' => 'Ta session a expiré. Recharge la page et réessaie.',
        ]);
    }
}
