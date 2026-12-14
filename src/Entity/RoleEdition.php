<?php

namespace App\Entity;

use App\Repository\RoleEditionRepository;
use App\Security\Role;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RoleEditionRepository::class)]
#[ORM\UniqueConstraint(columns: ['utilisateur_id', 'edition_annee', 'role'])]
class RoleEdition
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Utilisateur $utilisateur;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'edition_annee', referencedColumnName: 'annee', nullable: false, onDelete: 'CASCADE')]
    private Edition $edition;

    #[ORM\Column(length: 20, enumType: Role::class)]
    private Role $role;

    public function __construct(Utilisateur $utilisateur, Edition $edition, Role $role)
    {
        $this->utilisateur = $utilisateur;
        $this->edition = $edition;
        $this->role = $role;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUtilisateur(): Utilisateur
    {
        return $this->utilisateur;
    }

    public function getEdition(): Edition
    {
        return $this->edition;
    }

    public function getRole(): Role
    {
        return $this->role;
    }
}
