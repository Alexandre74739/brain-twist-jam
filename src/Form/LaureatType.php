<?php

namespace App\Form;

use App\Entity\Equipe;
use App\Jam\NouveauLaureat;
use App\Jam\Recompense;
use App\Repository\EquipeRepository;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class LaureatType extends AbstractType
{
    public function __construct(
        private readonly EquipeRepository $equipes,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('equipe', HiddenType::class, [
                'label' => 'Équipe',
                'invalid_message' => 'Cette équipe n\'existe plus.',
                'error_bubbling' => false,
                'data_class' => null,
            ])
            ->add('recompense', EnumType::class, [
                'class' => Recompense::class,
                'label' => 'Récompense',
                'expanded' => true,
                'choice_label' => static fn (Recompense $recompense) => $recompense->libelle(),
            ])
        ;

        $builder->get('equipe')->addModelTransformer(new CallbackTransformer(
            static fn (?Equipe $equipe): string => (string) $equipe?->getId(),
            function (?string $id): ?Equipe {
                if (null === $id || '' === $id) {
                    return null;
                }

                return (ctype_digit($id) ? $this->equipes->find((int) $id) : null)
                    ?? throw new TransformationFailedException('Équipe introuvable.');
            },
        ));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => NouveauLaureat::class,
        ]);
    }
}
