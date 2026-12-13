<?php

namespace App\Entity;

use App\Repository\ActuRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ActuRepository::class)]
#[ORM\Index(columns: ['valide', 'publiee_le'])]
class Actu
{
    public const int SLUG_LONGUEUR = 80;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 90, unique: true)]
    private ?string $slug = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Donne un titre à ton actu.')]
    #[Assert\Length(max: 120, maxMessage: 'Le titre ne doit pas dépasser {{ limit }} caractères.')]
    private ?string $titre = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'Écris le texte de ton actu.')]
    #[Assert\Length(max: 5000, maxMessage: 'Le texte ne doit pas dépasser {{ limit }} caractères.')]
    private ?string $contenu = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Utilisateur $auteur = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $valide = false;

    #[ORM\Column]
    private \DateTimeImmutable $creeLe;

    #[ORM\Column]
    #[Assert\NotNull(message: 'Indique quand publier ton actu.')]
    private ?\DateTimeImmutable $publieeLe;

    public function __construct(?Utilisateur $auteur = null, ?\DateTimeImmutable $creeLe = null)
    {
        $this->auteur = $auteur;
        $this->creeLe = $creeLe ?? new \DateTimeImmutable();
        $this->publieeLe = $this->creeLe;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(?string $titre): static
    {
        $this->titre = $titre;

        return $this;
    }

    public function getContenu(): ?string
    {
        return $this->contenu;
    }

    public function setContenu(?string $contenu): static
    {
        $this->contenu = $contenu;

        return $this;
    }

    public function getAuteur(): ?Utilisateur
    {
        return $this->auteur;
    }

    public function estDe(Utilisateur $utilisateur): bool
    {
        return null !== $this->auteur && $this->auteur->getId() === $utilisateur->getId();
    }

    public function isValide(): bool
    {
        return $this->valide;
    }

    public function getCreeLe(): \DateTimeImmutable
    {
        return $this->creeLe;
    }

    public function getPublieeLe(): ?\DateTimeImmutable
    {
        return $this->publieeLe;
    }

    public function setPublieeLe(?\DateTimeImmutable $publieeLe): static
    {
        $this->publieeLe = $publieeLe;

        return $this;
    }

    public function publier(): static
    {
        $this->valide = true;

        return $this;
    }

    public function valider(\DateTimeImmutable $maintenant): static
    {
        $this->valide = true;

        if (null === $this->publieeLe || $this->publieeLe < $maintenant) {
            $this->publieeLe = $maintenant;
        }

        return $this;
    }

    public function estProgrammeeA(\DateTimeImmutable $maintenant): bool
    {
        return $this->valide && $this->publieeLe > $maintenant;
    }
}
