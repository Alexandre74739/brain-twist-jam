<?php

namespace App\Entity;

use App\Repository\ParticipationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ParticipationRepository::class)]
#[ORM\UniqueConstraint(columns: ['utilisateur_id', 'equipe_edition_id'])]
class Participation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Utilisateur $utilisateur;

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

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUtilisateur(): ?Utilisateur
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
            ->filter(fn (self $participation) => $participation !== $this)
            ->map(static fn (self $participation) => $participation->utilisateur)
            ->getValues();
    }
}
