<?php

namespace App\Profil;

use App\Entity\PhotoProfil;
use App\Entity\Utilisateur;
use App\Repository\PhotoProfilRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final readonly class GestionPhoto
{
    private const int COTE = 256;

    public function __construct(
        private PhotoProfilRepository $photos,
        private EntityManagerInterface $entityManager,
    ) {}

    public function remplacer(Utilisateur $utilisateur, UploadedFile $fichier): bool
    {
        $contenu = $this->reencoder($fichier->getContent());
        if (null === $contenu) {
            return false;
        }

        $nouvellePhoto = new PhotoProfil($utilisateur, $contenu, 'image/webp');

        $this->entityManager->wrapInTransaction(function () use ($utilisateur, $nouvellePhoto): void {
            $anciennePhoto = $this->photos->trouverPour($utilisateur);
            if (null !== $anciennePhoto) {
                $this->entityManager->remove($anciennePhoto);
                $this->entityManager->flush();
            }

            $this->entityManager->persist($nouvellePhoto);
            $utilisateur->marquerPhotoModifiee();
            $this->entityManager->flush();
        });

        return true;
    }

    public function supprimer(Utilisateur $utilisateur): void
    {
        $photo = $this->photos->trouverPour($utilisateur);
        if (null !== $photo) {
            $this->entityManager->remove($photo);
        }

        $utilisateur->oublierPhoto();
        $this->entityManager->flush();
    }

    private function reencoder(string $contenu): ?string
    {
        $source = @imagecreatefromstring($contenu);
        if (false === $source) {
            return null;
        }

        $largeur = imagesx($source);
        $hauteur = imagesy($source);
        $cote = min($largeur, $hauteur);

        $image = imagecreatetruecolor(self::COTE, self::COTE);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagecopyresampled($image, $source, 0, 0, intdiv($largeur - $cote, 2), intdiv($hauteur - $cote, 2), self::COTE, self::COTE, $cote, $cote);

        ob_start();
        $reussi = imagewebp($image, null, 85);
        $resultat = (string) ob_get_clean();

        return $reussi && '' !== $resultat ? $resultat : null;
    }
}
