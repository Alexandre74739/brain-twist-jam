<?php

namespace App\Entity;

use App\Repository\PhotoProfilRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PhotoProfilRepository::class)]
class PhotoProfil
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne]
    #[ORM\JoinColumn(nullable: false, unique: true, onDelete: 'CASCADE')]
    private Utilisateur $utilisateur;

    #[ORM\Column(type: Types::BLOB)]
    private mixed $contenu;

    #[ORM\Column(length: 30)]
    private string $typeMime;

    public function __construct(Utilisateur $utilisateur, string $contenu, string $typeMime)
    {
        $this->utilisateur = $utilisateur;
        $this->contenu = $contenu;
        $this->typeMime = $typeMime;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUtilisateur(): Utilisateur
    {
        return $this->utilisateur;
    }

    public function getContenu(): string
    {
        if (\is_resource($this->contenu)) {
            rewind($this->contenu);

            return stream_get_contents($this->contenu);
        }

        return $this->contenu;
    }

    public function getTypeMime(): string
    {
        return $this->typeMime;
    }
}
