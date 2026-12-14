<?php

namespace App\Jam;

use App\Entity\RoleEdition;
use App\Entity\Utilisateur;
use App\Repository\ParticipationRepository;
use App\Repository\RoleEditionRepository;
use App\Security\Role;

final readonly class HistoriqueJams
{
    public function __construct(
        private ParticipationRepository $participations,
        private RoleEditionRepository $roles,
    ) {}

    public function de(Utilisateur $utilisateur): array
    {
        $annees = [];

        foreach ($this->participations->historique($utilisateur) as $participation) {
            $edition = $participation->getEquipeEdition()->getEdition();
            $annees[$edition->getAnnee()] = new AnneeJam($edition, $participation, []);
        }

        $rolesParAnnee = [];
        foreach ($this->roles->historique($utilisateur) as $roleEdition) {
            $rolesParAnnee[$roleEdition->getEdition()->getAnnee()][] = $roleEdition;
        }

        foreach ($rolesParAnnee as $annee => $rolesEdition) {
            $roles = array_map(static fn (RoleEdition $roleEdition) => $roleEdition->getRole(), $rolesEdition);
            usort($roles, static fn (Role $a, Role $b) => array_search($a, Role::cases(), true) <=> array_search($b, Role::cases(), true));
            $annees[$annee] ??= new AnneeJam($rolesEdition[0]->getEdition(), null, $roles);
        }

        krsort($annees);

        return array_values($annees);
    }
}
