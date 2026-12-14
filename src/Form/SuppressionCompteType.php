<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\IdenticalTo;
use Symfony\Component\Validator\Constraints\NotBlank;

final class SuppressionCompteType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('confirmation', TextType::class, [
            'label' => \sprintf($options['admin'] ? 'Pour confirmer, écris le pseudo du compte : %s' : 'Pour confirmer, écris ton pseudo : %s', $options['pseudo']),
            'attr' => ['autocomplete' => 'off', 'spellcheck' => 'false'],
            'constraints' => [
                new NotBlank(message: $options['admin'] ? 'Écris le pseudo du compte pour confirmer.' : 'Écris ton pseudo pour confirmer.'),
                new IdenticalTo(value: $options['pseudo'], message: $options['admin'] ? 'Ce n\'est pas le pseudo de ce compte. Recopie-le exactement pour confirmer.' : 'Ce n\'est pas ton pseudo. Recopie-le exactement pour confirmer.'),
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('pseudo');
        $resolver->setAllowedTypes('pseudo', 'string');
        $resolver->setDefaults([
            'admin' => false,
            'csrf_message' => 'Ta session a expiré. Recharge la page et réessaie.',
        ]);
        $resolver->setAllowedTypes('admin', 'bool');
    }
}
