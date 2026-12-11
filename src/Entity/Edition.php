<?php

namespace App\Entity;

use App\Repository\EditionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EditionRepository::class)]
class Edition
{
    #[ORM\Id]
    #[ORM\Column(type: Types::SMALLINT)]
    private int $annee;

    #[ORM\Column(length: 80, nullable: true)]
    private ?string $theme = null;

    public function __construct(int $annee)
    {
        $this->annee = $annee;
    }

    public function getAnnee(): int
    {
        return $this->annee;
    }

    public function getTheme(): ?string
    {
        return $this->theme;
    }

    public function setTheme(?string $theme): static
    {
        $this->theme = $theme;

        return $this;
    }
}
