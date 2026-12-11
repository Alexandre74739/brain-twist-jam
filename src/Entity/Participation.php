<?php

namespace App\Entity;

use App\Repository\ParticipationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ParticipationRepository::class)]
class Participation
{
    #[ORM\Id]
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Utilisateur $utilisateur;

    #[ORM\Id]
    #[ORM\ManyToOne(inversedBy: 'participations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private EquipeEdition $equipeEdition;

    #[ORM\Column]
    private bool $estChef;

    public function __construct(Utilisateur $utilisateur, EquipeEdition $equipeEdition, bool $estChef)
    {
        $this->utilisateur = $utilisateur;
        $this->equipeEdition = $equipeEdition;
        $this->estChef = $estChef;
    }

    public function getUtilisateur(): Utilisateur
    {
        return $this->utilisateur;
    }

    public function getEquipeEdition(): EquipeEdition
    {
        return $this->equipeEdition;
    }

    public function getAnnee(): int
    {
        return $this->equipeEdition->getEdition()->getAnnee();
    }

    public function estChef(): bool
    {
        return $this->estChef;
    }

    public function getCoequipiers(): array
    {
        return $this->equipeEdition->getParticipations()
            ->filter(fn (self $participation) => $participation->utilisateur !== $this->utilisateur)
            ->map(static fn (self $participation) => $participation->utilisateur)
            ->getValues();
    }
}
