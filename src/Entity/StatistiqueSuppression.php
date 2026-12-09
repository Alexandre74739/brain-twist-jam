<?php

namespace App\Entity;

use App\Profil\MotifSuppression;
use App\Repository\StatistiqueSuppressionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StatistiqueSuppressionRepository::class)]
#[ORM\UniqueConstraint(columns: ['mois', 'motif'])]
class StatistiqueSuppression
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $mois;

    #[ORM\Column(length: 20, enumType: MotifSuppression::class)]
    private MotifSuppression $motif;

    #[ORM\Column]
    private int $nombre = 0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMois(): \DateTimeImmutable
    {
        return $this->mois;
    }

    public function getMotif(): MotifSuppression
    {
        return $this->motif;
    }

    public function getNombre(): int
    {
        return $this->nombre;
    }
}
