<?php

namespace App\Security;

use App\Entity\Utilisateur;
use App\Repository\UtilisateurRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class Inscription
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher,
        private EntityManagerInterface $entityManager,
        private UtilisateurRepository $utilisateurRepository,
        private ConfirmationEmail $confirmationEmail,
    ) {
    }

    public function inscrire(Utilisateur $utilisateur, string $motDePasse): void
    {
        if (null !== $this->utilisateurRepository->trouverParEmail((string) $utilisateur->getEmail())) {
            return;
        }

        $utilisateur->setPassword($this->passwordHasher->hashPassword($utilisateur, $motDePasse));

        try {
            $this->entityManager->persist($utilisateur);
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            return;
        }

        $this->confirmationEmail->envoyer($utilisateur);
    }
}
