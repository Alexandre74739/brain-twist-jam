<?php

namespace App\Admin;

use App\Entity\Utilisateur;
use App\Equipe\GestionEquipe;
use App\Security\Role;
use Doctrine\ORM\EntityManagerInterface;

final readonly class AttributionRoles
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private GestionEquipe $gestionEquipe,
    ) {}

    public function attribuer(Utilisateur $utilisateur, array $roles): ?string
    {
        foreach (Role::cases() as $role) {
            \in_array($role, $roles, true) ? $utilisateur->ajouterRole($role) : $utilisateur->retirerRole($role);
        }

        if ($utilisateur->estParticipant()) {
            $this->entityManager->flush();

            return null;
        }

        return $this->gestionEquipe->exclure($utilisateur);
    }
}
