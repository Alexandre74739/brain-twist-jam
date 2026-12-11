<?php

namespace App\Form;

use App\Entity\Equipe;
use App\Entity\Utilisateur;
use App\Security\Role;
use App\Repository\EquipeRepository;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Exception\TransformationFailedException;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class UtilisateurAdminType extends AbstractType
{
    public function __construct(
        private readonly EquipeRepository $equipes,
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('email', EmailType::class, [
                'label' => 'E-mail',
                'attr' => ['autocomplete' => 'off', 'maxlength' => 180],
            ])
            ->add('equipe', HiddenType::class, [
                'label' => 'Équipe',
                'mapped' => false,
                'required' => false,
                'data' => $options['data']?->getEquipe(),
                'invalid_message' => 'Cette équipe n\'existe plus.',
                'error_bubbling' => false,
                'data_class' => null,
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

        if ($options['creation']) {
            $builder
                ->add('roles', EnumType::class, [
                    'class' => Role::class,
                    'label' => 'Rôles',
                    'choice_label' => static fn (Role $role) => $role->libelle(),
                    'mapped' => false,
                    'multiple' => true,
                    'expanded' => true,
                    'required' => false,
                ])
                ->add('motDePasse', MotDePasseAdminType::class)
            ;
        }
    }

    public function getParent(): string
    {
        return InformationsPersonnellesType::class;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Utilisateur::class,
            'creation' => false,
            'constraints' => [new UniqueEntity(fields: ['email'], message: 'Un autre compte utilise déjà cette adresse e-mail.')],
        ]);
        $resolver->setAllowedTypes('creation', 'bool');
    }
}
