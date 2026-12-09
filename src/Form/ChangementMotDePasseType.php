<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraints\NotBlank;

final class ChangementMotDePasseType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if ($options['avec_mot_de_passe_actuel']) {
            $builder->add('motDePasseActuel', PasswordType::class, [
                'label' => 'Mot de passe actuel',
                'priority' => 10,
                'attr' => ['autocomplete' => 'new-password'],
                'constraints' => [
                    new NotBlank(message: 'Indique ton mot de passe actuel.'),
                    new UserPassword(message: 'Ce n\'est pas ton mot de passe actuel.'),
                ],
            ]);
        }
    }

    public function getParent(): string
    {
        return NouveauMotDePasseType::class;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'avec_mot_de_passe_actuel' => true,
            'csrf_message' => 'Ta session a expiré. Recharge la page et réessaie.',
        ]);
        $resolver->setAllowedTypes('avec_mot_de_passe_actuel', 'bool');
    }
}
