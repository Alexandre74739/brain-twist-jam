<?php

namespace App\Form;

use App\Equipe\TypeImage;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Constraints\NotNull;

final class ImageEquipeType extends AbstractType
{
    public const TYPES_ACCEPTES = ['image/jpeg', 'image/png', 'image/webp'];

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $type = $options['type_image'];

        $builder->add('image', FileType::class, [
            'label' => \sprintf('Changer %s', TypeImage::Logo === $type ? 'le logo' : 'la bannière'),
            'attr' => ['accept' => implode(',', self::TYPES_ACCEPTES)],
            'constraints' => [
                new NotNull(message: 'Choisis une image.'),
                new Image(
                    maxSize: '2M',
                    mimeTypes: self::TYPES_ACCEPTES,
                    minWidth: intdiv($type->largeur(), 4),
                    minHeight: intdiv($type->hauteur(), 4),
                    maxWidth: 6000,
                    maxHeight: 6000,
                    maxSizeMessage: 'Ton image est trop lourde ({{ size }} {{ suffix }}). Maximum : {{ limit }} {{ suffix }}.',
                    mimeTypesMessage: 'Choisis une image JPEG, PNG ou WebP.',
                    minWidthMessage: 'Ton image est trop petite : {{ min_width }} pixels de large minimum.',
                    minHeightMessage: 'Ton image est trop petite : {{ min_height }} pixels de haut minimum.',
                    maxWidthMessage: 'Ton image est trop grande : {{ max_width }} pixels de large maximum.',
                    maxHeightMessage: 'Ton image est trop grande : {{ max_height }} pixels de haut maximum.',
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
        $resolver->setRequired('type_image');
        $resolver->setAllowedTypes('type_image', TypeImage::class);
        $resolver->setDefaults([
            'csrf_message' => 'Ta session a expiré. Recharge la page et réessaie.',
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'image_equipe';
    }
}
