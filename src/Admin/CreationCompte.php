<?php

namespace App\Admin;

use App\Entity\Equipe;
use App\Entity\Utilisateur;
use App\Equipe\GestionEquipe;
use App\Security\Role;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class CreationCompte
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private GestionEquipe $gestionEquipe,
        private UserPasswordHasherInterface $passwordHasher,
    ) {}

    public function creer(Utilisateur $utilisateur, string $motDePasse, array $roles, ?Equipe $equipe): void
    {
        $utilisateur->setPassword($this->passwordHasher->hashPassword($utilisateur, $motDePasse));
        $utilisateur->imposerChangementMotDePasse();
        $utilisateur->marquerVerifie();
        array_walk($roles, static fn (Role $role) => $utilisateur->ajouterRole($role));

        $connexion = $this->entityManager->getConnection();
        $connexion->beginTransaction();

        try {
            $this->entityManager->persist($utilisateur);
            $this->entityManager->flush();
            $this->gestionEquipe->affecter($utilisateur, $equipe);
            $connexion->commit();
        } catch (\Throwable $erreur) {
            if ($connexion->isTransactionActive()) {
                $connexion->rollBack();
            }

            throw $erreur;
        }
    }
}
