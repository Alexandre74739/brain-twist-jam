<?php

namespace App\Entity;

use App\Planning\TypeEvenement;
use App\Repository\EvenementPlanningRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: EvenementPlanningRepository::class)]
#[ORM\Index(columns: ['edition_id', 'debut_le'])]
class EvenementPlanning
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(referencedColumnName: 'annee', nullable: false, onDelete: 'CASCADE')]
    private Edition $edition;

    #[ORM\Column(length: 20, enumType: TypeEvenement::class, options: ['default' => 'evenement'])]
    private TypeEvenement $type = TypeEvenement::Evenement;

    #[ORM\Column(options: ['default' => true])]
    private bool $valide = true;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Utilisateur $proposePar = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Donne un titre à l\'événement.')]
    #[Assert\Length(max: 80, maxMessage: 'Le titre ne doit pas dépasser {{ limit }} caractères.')]
    private ?string $titre = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 2000, maxMessage: 'La description ne doit pas dépasser {{ limit }} caractères.')]
    private ?string $description = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'Indique quand l\'événement commence.')]
    private ?\DateTimeImmutable $debutLe = null;

    #[ORM\Column(nullable: true)]
    #[Assert\GreaterThanOrEqual(propertyPath: 'debutLe', message: 'La fin doit venir après le début.')]
    private ?\DateTimeImmutable $finLe = null;

    public function __construct(Edition $edition)
    {
        $this->edition = $edition;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEdition(): Edition
    {
        return $this->edition;
    }

    public function getType(): TypeEvenement
    {
        return $this->type;
    }

    public function setType(TypeEvenement $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function isValide(): bool
    {
        return $this->valide;
    }

    public function setValide(bool $valide): static
    {
        $this->valide = $valide;

        return $this;
    }

    public function getProposePar(): ?Utilisateur
    {
        return $this->proposePar;
    }

    public function setProposePar(?Utilisateur $proposePar): static
    {
        $this->proposePar = $proposePar;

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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getDebutLe(): ?\DateTimeImmutable
    {
        return $this->debutLe;
    }

    public function setDebutLe(?\DateTimeImmutable $debutLe): static
    {
        $this->debutLe = $debutLe;

        return $this;
    }

    public function getFinLe(): ?\DateTimeImmutable
    {
        return $this->finLe;
    }

    public function setFinLe(?\DateTimeImmutable $finLe): static
    {
        $this->finLe = $finLe;

        return $this;
    }
}
