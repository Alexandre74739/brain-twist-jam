<?php

namespace App\Form;

use App\Entity\Utilisateur;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Validator\Constraints\IsTrue;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

final class InscriptionType extends AbstractType
{
    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('prenom', TextType::class, [
                'label' => 'Prénom',
                'attr' => ['autocomplete' => 'given-name'],
            ])
            ->add('nom', TextType::class, [
                'label' => 'Nom',
                'attr' => ['autocomplete' => 'family-name'],
            ])
            ->add('pseudo', TextType::class, [
                'label' => 'Pseudo',
                'help' => 'C\'est le nom affiché dans ton équipe et au classement.',
                'attr' => ['autocomplete' => 'nickname', 'maxlength' => 30],
            ])
            ->add('dateNaissance', DateType::class, [
                'label' => 'Date de naissance',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'attr' => ['autocomplete' => 'bday'],
            ])
            ->add('ville', TextType::class, [
                'label' => 'Ville',
                'attr' => ['autocomplete' => 'address-level2'],
            ])
        ;

        if (!$options['avec_google']) {
            $this->ajouterIdentifiants($builder);
            $builder->add('siteWeb', TextType::class, [
                'mapped' => false,
                'required' => false,
                'label' => 'Laisse ce champ vide',
                'attr' => ['tabindex' => '-1', 'autocomplete' => 'off'],
            ]);
        }

        $builder->add('accepteConfidentialite', CheckboxType::class, [
            'mapped' => false,
            'label' => \sprintf(
                'J\'accepte que ces informations servent à organiser la jam et à me tenir au courant, comme expliqué dans la <a href="%s" target="_blank" class="font-semibold text-violet underline underline-offset-4">politique de confidentialité<span class="sr-only"> (nouvel onglet)</span></a>.',
                $this->urlGenerator->generate('app_confidentialite'),
            ),
            'label_html' => true,
            'constraints' => [
                new IsTrue(message: 'Accepte la politique de confidentialité pour t\'inscrire.'),
            ],
        ]);
    }

    private function ajouterIdentifiants(FormBuilderInterface $builder): void
    {
        $builder
            ->add('email', EmailType::class, [
                'label' => 'Adresse e-mail',
                'help' => 'Tu y recevras un lien pour confirmer ton inscription.',
                'attr' => ['autocomplete' => 'email'],
            ])
            ->add('motDePasse', RepeatedType::class, [
                'type' => PasswordType::class,
                'mapped' => false,
                'invalid_message' => 'Les deux mots de passe ne sont pas identiques.',
                'first_options' => [
                    'label' => 'Mot de passe',
                    'help' => 'Au moins 10 caractères.',
                    'attr' => ['autocomplete' => 'new-password'],
                ],
                'second_options' => [
                    'label' => 'Confirme ton mot de passe',
                    'attr' => ['autocomplete' => 'new-password'],
                ],
                'constraints' => [
                    new NotBlank(message: 'Choisis un mot de passe.'),
                    new Length(min: 10, max: 4096, minMessage: 'Ton mot de passe doit faire au moins {{ limit }} caractères.'),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Utilisateur::class,
            'avec_google' => false,
        ]);
        $resolver->setAllowedTypes('avec_google', 'bool');
    }
}
