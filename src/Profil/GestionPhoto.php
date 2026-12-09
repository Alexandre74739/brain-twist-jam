<?php

namespace App\Profil;

use App\Entity\PhotoProfil;
use App\Entity\Utilisateur;
use App\Repository\PhotoProfilRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final readonly class GestionPhoto
{
    public function __construct(
        private PhotoProfilRepository $photos,
        private EntityManagerInterface $entityManager,
    ) {}

    public function remplacer(Utilisateur $utilisateur, UploadedFile $fichier): void
    {
        $nouvellePhoto = new PhotoProfil($utilisateur, $fichier->getContent(), (string) $fichier->getMimeType());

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
}
