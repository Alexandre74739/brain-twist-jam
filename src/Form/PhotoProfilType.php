<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Constraints\NotNull;

final class PhotoProfilType extends AbstractType
{
    public const TYPES_ACCEPTES = ['image/jpeg', 'image/png', 'image/webp'];

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('photo', FileType::class, [
            'label' => 'Changer ma photo',
            'attr' => ['accept' => implode(',', self::TYPES_ACCEPTES)],
            'constraints' => [
                new NotNull(message: 'Choisis une image.'),
                new Image(
                    maxSize: '1M',
                    mimeTypes: self::TYPES_ACCEPTES,
                    minWidth: 64,
                    minHeight: 64,
                    maxWidth: 4096,
                    maxHeight: 4096,
                    maxSizeMessage: 'Ton image est trop lourde ({{ size }} {{ suffix }}). Maximum : {{ limit }} {{ suffix }}.',
                    mimeTypesMessage: 'Choisis une image JPEG, PNG ou WebP.',
                    minWidthMessage: 'Ton image est trop petite : 64 pixels de large minimum.',
                    minHeightMessage: 'Ton image est trop petite : 64 pixels de haut minimum.',
                    maxWidthMessage: 'Ton image est trop grande : 4096 pixels de large maximum.',
                    maxHeightMessage: 'Ton image est trop grande : 4096 pixels de haut maximum.',
                    sizeNotDetectedMessage: 'Impossible de lire cette image. Essaie avec une autre.',
                    uploadIniSizeErrorMessage: 'Ton image est trop lourde pour être envoyée.',
                    uploadFormSizeErrorMessage: 'Ton image est trop lourde pour être envoyée.',
                    uploadErrorMessage: 'L\'envoi de ton image a échoué. Réessaie.',
                    uploadPartialErrorMessage: 'L\'envoi de ton image a été interrompu. Réessaie.',
                    uploadNoFileErrorMessage: 'Choisis une image.',
                ),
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
