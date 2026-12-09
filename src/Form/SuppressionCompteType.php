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
            'label' => \sprintf('Pour confirmer, écris ton pseudo : %s', $options['pseudo']),
            'attr' => ['autocomplete' => 'off', 'spellcheck' => 'false'],
            'constraints' => [
                new NotBlank(message: 'Écris ton pseudo pour confirmer.'),
                new IdenticalTo(value: $options['pseudo'], message: 'Ce n\'est pas ton pseudo. Recopie-le exactement pour confirmer.'),
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('pseudo');
        $resolver->setAllowedTypes('pseudo', 'string');
        $resolver->setDefaults([
            'csrf_message' => 'Ta session a expiré. Recharge la page et réessaie.',
        ]);
    }
}
