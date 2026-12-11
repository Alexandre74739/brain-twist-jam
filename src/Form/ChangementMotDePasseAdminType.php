<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ChangementMotDePasseAdminType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('motDePasse', MotDePasseAdminType::class, [
            'first_options' => [
                'label' => 'Nouveau mot de passe provisoire',
                'help' => 'Au moins 10 caractères.',
                'attr' => ['autocomplete' => 'new-password'],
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
