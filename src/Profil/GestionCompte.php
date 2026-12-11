<?php

namespace App\Profil;

use App\Entity\Utilisateur;
use App\Repository\EquipeRepository;
use App\Repository\StatistiqueQuotidienneRepository;
use App\Repository\StatistiqueSuppressionRepository;
use App\Statistiques\Indicateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class GestionCompte
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
        private StatistiqueSuppressionRepository $statistiques,
        private EquipeRepository $equipes,
        private StatistiqueQuotidienneRepository $statistiquesQuotidiennes,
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
        $utilisateur->confirmerChangementMotDePasse();
        $this->entityManager->flush();
    }

    public function imposerMotDePasse(Utilisateur $utilisateur, string $motDePasse): void
    {
        $utilisateur->setPassword($this->passwordHasher->hashPassword($utilisateur, $motDePasse));
        $utilisateur->imposerChangementMotDePasse();
        $this->entityManager->flush();
    }

    public function estLeMotDePasseActuel(Utilisateur $utilisateur, string $motDePasse): bool
    {
        return null !== $utilisateur->getPassword() && $this->passwordHasher->isPasswordValid($utilisateur, $motDePasse);
    }

    public function supprimer(Utilisateur $utilisateur, MotifSuppression $motif): void
    {
        $this->entityManager->wrapInTransaction(function () use ($utilisateur, $motif): void {
            $equipe = $utilisateur->getEquipe();
            if (null !== $equipe && 1 === $this->equipes->compterMembres($equipe)) {
                $this->entityManager->remove($equipe);
            } elseif (null !== $equipe && $equipe->estChef($utilisateur)) {
                $successeur = $equipe->successeurDe($utilisateur);
                if (null !== $successeur) {
                    $equipe->nommerChef($successeur);
                }
            }

            $this->entityManager->remove($utilisateur);
            $this->entityManager->flush();
            $this->statistiques->compter($motif);

            if (MotifSuppression::Demande === $motif) {
                $this->statistiquesQuotidiennes->compter(Indicateur::Desinscriptions);
            }
        });
    }
}
