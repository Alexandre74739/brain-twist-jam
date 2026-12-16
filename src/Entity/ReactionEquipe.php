<?php

namespace App\Entity;

use App\Jeu\Reaction;
use App\Repository\ReactionEquipeRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ReactionEquipeRepository::class)]
#[ORM\UniqueConstraint(columns: ['equipe_id', 'utilisateur_id'])]
class ReactionEquipe
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Equipe $equipe;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Utilisateur $utilisateur;

    #[ORM\Column(length: 20, enumType: Reaction::class)]
    private Reaction $reaction;

    #[ORM\Column]
    private \DateTimeImmutable $ajouteeLe;

    public function __construct(Equipe $equipe, Utilisateur $utilisateur, Reaction $reaction)
    {
        $this->equipe = $equipe;
        $this->utilisateur = $utilisateur;
        $this->reaction = $reaction;
        $this->ajouteeLe = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEquipe(): Equipe
    {
        return $this->equipe;
    }

    public function getUtilisateur(): Utilisateur
    {
        return $this->utilisateur;
    }

    public function getReaction(): Reaction
    {
        return $this->reaction;
    }

    public function getAjouteeLe(): \DateTimeImmutable
    {
        return $this->ajouteeLe;
    }
}
