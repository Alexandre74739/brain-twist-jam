<?php

namespace App\Entity;

use App\Jam\Badge;
use App\Jam\Recompense;
use App\Repository\EquipeEditionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EquipeEditionRepository::class)]
#[ORM\UniqueConstraint(columns: ['edition_annee', 'nom'])]
class EquipeEdition
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'edition_annee', referencedColumnName: 'annee', nullable: false, onDelete: 'CASCADE')]
    private Edition $edition;

    #[ORM\Column(length: 40)]
    private string $nom;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $lienItch;

    #[ORM\Column(type: Types::SMALLINT, options: ['default' => 0])]
    private int $badges = 0;

    #[ORM\Column(type: Types::SMALLINT, nullable: true)]
    private ?int $classement = null;

    #[ORM\OneToMany(targetEntity: Participation::class, mappedBy: 'equipeEdition')]
    private Collection $participations;

    public function __construct(Edition $edition, string $nom, ?string $lienItch)
    {
        $this->edition = $edition;
        $this->nom = $nom;
        $this->lienItch = $lienItch;
        $this->participations = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEdition(): Edition
    {
        return $this->edition;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function getLienItch(): ?string
    {
        return $this->lienItch;
    }

    public function getBadges(): array
    {
        return Badge::decoder($this->badges);
    }

    public function recompenser(array $badges, ?int $classement): static
    {
        $this->badges = Badge::encoder($badges);
        $this->classement = $classement;

        return $this;
    }

    public function getClassement(): ?int
    {
        return $this->classement;
    }

    public function getRecompense(): ?Recompense
    {
        return Recompense::depuis($this->classement, $this->getBadges());
    }

    public function getParticipations(): Collection
    {
        return $this->participations;
    }
}
