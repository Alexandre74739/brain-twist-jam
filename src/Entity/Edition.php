<?php

namespace App\Entity;

use App\Repository\EditionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: EditionRepository::class)]
#[UniqueEntity(fields: ['annee'], message: 'Cette édition existe déjà.')]
class Edition
{
    #[ORM\Id]
    #[ORM\Column(type: Types::SMALLINT)]
    private int $annee;

    #[ORM\Column(length: 80, nullable: true)]
    #[Assert\Length(max: 80, maxMessage: 'Le thème ne doit pas dépasser {{ limit }} caractères.')]
    private ?string $theme = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $themeReveleLe = null;

    #[ORM\Column(nullable: true)]
    #[Assert\GreaterThan(propertyPath: 'themeReveleLe', message: 'La fin du rendu doit venir après la révélation du thème.')]
    private ?\DateTimeImmutable $renduLe = null;

    #[ORM\Column(nullable: true)]
    #[Assert\GreaterThan(propertyPath: 'renduLe', message: 'Les résultats doivent venir après la fin du rendu.')]
    private ?\DateTimeImmutable $resultatsLe = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $enCours = false;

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

    public function getThemeReveleLe(): ?\DateTimeImmutable
    {
        return $this->themeReveleLe;
    }

    public function setThemeReveleLe(?\DateTimeImmutable $themeReveleLe): static
    {
        $this->themeReveleLe = $themeReveleLe;

        return $this;
    }

    public function getRenduLe(): ?\DateTimeImmutable
    {
        return $this->renduLe;
    }

    public function setRenduLe(?\DateTimeImmutable $renduLe): static
    {
        $this->renduLe = $renduLe;

        return $this;
    }

    public function getResultatsLe(): ?\DateTimeImmutable
    {
        return $this->resultatsLe;
    }

    public function setResultatsLe(?\DateTimeImmutable $resultatsLe): static
    {
        $this->resultatsLe = $resultatsLe;

        return $this;
    }

    public function themeVisibleA(\DateTimeImmutable $instant): bool
    {
        return null !== $this->theme && null !== $this->themeReveleLe && $this->themeReveleLe <= $instant;
    }

    public function isEnCours(): bool
    {
        return $this->enCours;
    }

    public function setEnCours(bool $enCours): static
    {
        $this->enCours = $enCours;

        return $this;
    }
}
