<?php

namespace App\Entity;

use App\Equipe\AppartientAEquipe;
use App\Repository\InvitationEquipeRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: InvitationEquipeRepository::class)]
#[ORM\UniqueConstraint(columns: ['equipe_id', 'invite_id'])]
class InvitationEquipe implements AppartientAEquipe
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
    private Utilisateur $invite;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Utilisateur $invitePar;

    #[ORM\Column]
    private \DateTimeImmutable $creeLe;

    public function __construct(Equipe $equipe, Utilisateur $invite, Utilisateur $invitePar)
    {
        $this->equipe = $equipe;
        $this->invite = $invite;
        $this->invitePar = $invitePar;
        $this->creeLe = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEquipe(): Equipe
    {
        return $this->equipe;
    }

    public function getInvite(): Utilisateur
    {
        return $this->invite;
    }

    public function getInvitePar(): ?Utilisateur
    {
        return $this->invitePar;
    }

    public function getCreeLe(): \DateTimeImmutable
    {
        return $this->creeLe;
    }
}
