<?php

namespace App\Profil;

use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class GestionCompte
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
    ) {}

    public function enregistrer(): void
    {
        $this->entityManager->flush();
    }

    public function annulerModifications(Utilisateur $utilisateur): void
    {
        $this->entityManager->refresh($utilisateur);
    }

    public function changerMotDePasse(Utilisateur $utilisateur, string $motDePasse): void
    {
        $utilisateur->setPassword($this->passwordHasher->hashPassword($utilisateur, $motDePasse));
        $this->entityManager->flush();
    }

    public function supprimer(Utilisateur $utilisateur): void
    {
        $this->entityManager->remove($utilisateur);
        $this->entityManager->flush();
    }
}
