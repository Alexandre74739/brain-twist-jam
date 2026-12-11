<?php

namespace App\Form;

use App\Entity\DemandeEquipe;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;

final class DemandeEquipeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('message', TextareaType::class, [
            'label' => 'Présente-toi (facultatif)',
            'required' => false,
            'help' => 'Ce que tu sais faire, tes disponibilités… Visible par les membres de l\'équipe.',
            'attr' => ['maxlength' => DemandeEquipe::MESSAGE_MAX, 'rows' => 4, 'placeholder' => 'Ex. : Dev Godot, dispo tout le week-end.'],
            'constraints' => [
                new Length(max: DemandeEquipe::MESSAGE_MAX, maxMessage: 'Ton message doit faire au plus {{ limit }} caractères.'),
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
