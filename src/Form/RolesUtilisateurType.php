<?php

namespace App\Form;

use App\Security\Role;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class RolesUtilisateurType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('roles', EnumType::class, [
            'class' => Role::class,
            'label' => 'Rôles',
            'choice_label' => static fn (Role $role) => $role->libelle(),
            'multiple' => true,
            'expanded' => true,
            'required' => false,
            'constraints' => $options['soi_meme'] ? [
                new Assert\Callback(static function (array $roles, ExecutionContextInterface $contexte): void {
                    if (!\in_array(Role::Admin, $roles, true)) {
                        $contexte->addViolation('Tu ne peux pas retirer ton propre rôle admin.');
                    }
                }),
            ] : [],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'soi_meme' => false,
            'csrf_message' => 'Ta session a expiré. Recharge la page et réessaie.',
        ]);
        $resolver->setAllowedTypes('soi_meme', 'bool');
    }
}
