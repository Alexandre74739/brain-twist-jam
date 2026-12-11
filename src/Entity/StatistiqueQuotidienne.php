<?php

namespace App\Entity;

use App\Repository\StatistiqueQuotidienneRepository;
use App\Statistiques\Indicateur;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StatistiqueQuotidienneRepository::class)]
#[ORM\UniqueConstraint(columns: ['jour', 'indicateur'])]
class StatistiqueQuotidienne
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $jour;

    #[ORM\Column(length: 20, enumType: Indicateur::class)]
    private Indicateur $indicateur;

    #[ORM\Column]
    private int $nombre = 0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getJour(): \DateTimeImmutable
    {
        return $this->jour;
    }

    public function getIndicateur(): Indicateur
    {
        return $this->indicateur;
    }

    public function getNombre(): int
    {
        return $this->nombre;
    }
}
