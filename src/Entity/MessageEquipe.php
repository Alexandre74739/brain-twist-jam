<?php

namespace App\Entity;

use App\Repository\MessageEquipeRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MessageEquipeRepository::class)]
#[ORM\Index(columns: ['equipe_id', 'id'])]
class MessageEquipe
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Equipe $equipe;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Utilisateur $auteur;

    #[ORM\Column(type: Types::TEXT)]
    private string $contenu;

    #[ORM\Column]
    private \DateTimeImmutable $envoyeLe;

    public function __construct(Equipe $equipe, Utilisateur $auteur, string $contenu)
    {
        $this->equipe = $equipe;
        $this->auteur = $auteur;
        $this->contenu = $contenu;
        $this->envoyeLe = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEquipe(): Equipe
    {
        return $this->equipe;
    }

    public function getAuteur(): ?Utilisateur
    {
        return $this->auteur;
    }

    public function getContenu(): string
    {
        return $this->contenu;
    }

    public function getEnvoyeLe(): \DateTimeImmutable
    {
        return $this->envoyeLe;
    }
}
