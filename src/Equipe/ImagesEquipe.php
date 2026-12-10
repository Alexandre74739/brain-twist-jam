<?php

namespace App\Equipe;

use App\Entity\Equipe;
use App\Entity\ImageEquipe;
use App\Repository\ImageEquipeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final readonly class ImagesEquipe
{
    public function __construct(
        private ImageEquipeRepository $images,
        private EntityManagerInterface $entityManager,
        private ActualisationEquipe $actualisation,
    ) {}

    public function remplacer(Equipe $equipe, TypeImage $type, UploadedFile $fichier): bool
    {
        $contenu = $this->reencoder($fichier->getContent(), $type);
        if (null === $contenu) {
            return false;
        }

        $nouvelleImage = new ImageEquipe($equipe, $type, $contenu, 'image/webp');

        $this->entityManager->wrapInTransaction(function () use ($equipe, $type, $nouvelleImage): void {
            $ancienneImage = $this->images->trouverPour($equipe, $type);
            if (null !== $ancienneImage) {
                $this->entityManager->remove($ancienneImage);
                $this->entityManager->flush();
            }

            $this->entityManager->persist($nouvelleImage);
            $equipe->marquerImageModifiee($type);
            $this->entityManager->flush();
        });
        $this->actualisation->signaler($equipe, ZoneEquipe::Entete, ZoneEquipe::Informations);

        return true;
    }

    public function supprimer(Equipe $equipe, TypeImage $type): void
    {
        $image = $this->images->trouverPour($equipe, $type);
        if (null !== $image) {
            $this->entityManager->remove($image);
        }

        $equipe->oublierImage($type);
        $this->entityManager->flush();
        $this->actualisation->signaler($equipe, ZoneEquipe::Entete, ZoneEquipe::Informations);
    }

    private function reencoder(string $contenu, TypeImage $type): ?string
    {
        $source = @imagecreatefromstring($contenu);
        if (false === $source) {
            return null;
        }

        $largeurSource = imagesx($source);
        $hauteurSource = imagesy($source);
        $ratio = $type->largeur() / $type->hauteur();

        $largeurCoupe = min($largeurSource, (int) round($hauteurSource * $ratio));
        $hauteurCoupe = min($hauteurSource, (int) round($largeurCoupe / $ratio));

        $image = imagecreatetruecolor($type->largeur(), $type->hauteur());
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagecopyresampled(
            $image,
            $source,
            0,
            0,
            intdiv($largeurSource - $largeurCoupe, 2),
            intdiv($hauteurSource - $hauteurCoupe, 2),
            $type->largeur(),
            $type->hauteur(),
            $largeurCoupe,
            $hauteurCoupe,
        );

        ob_start();
        $reussi = imagewebp($image, null, 85);
        $resultat = (string) ob_get_clean();

        return $reussi && '' !== $resultat ? $resultat : null;
    }
}
