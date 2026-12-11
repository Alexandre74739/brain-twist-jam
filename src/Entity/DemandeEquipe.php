<?php

namespace App\Entity;

use App\Equipe\AppartientAEquipe;
use App\Repository\DemandeEquipeRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DemandeEquipeRepository::class)]
#[ORM\UniqueConstraint(columns: ['equipe_id', 'demandeur_id'])]
class DemandeEquipe implements AppartientAEquipe
{
    public const int MESSAGE_MAX = 300;
    public const int EN_COURS_MAX = 3;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Equipe $equipe;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Utilisateur $demandeur;

    #[ORM\Column(type: Types::STRING, length: self::MESSAGE_MAX, nullable: true)]
    private ?string $message;

    #[ORM\Column]
    private \DateTimeImmutable $creeLe;

    public function __construct(Equipe $equipe, Utilisateur $demandeur, ?string $message)
    {
        $message = null === $message ? null : trim($message);

        $this->equipe = $equipe;
        $this->demandeur = $demandeur;
        $this->message = '' === $message ? null : $message;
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

    public function getDemandeur(): Utilisateur
    {
        return $this->demandeur;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function getCreeLe(): \DateTimeImmutable
    {
        return $this->creeLe;
    }
}
