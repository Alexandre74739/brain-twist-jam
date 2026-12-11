<?php

namespace App\Equipe;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class FiltreEquipes
{
    public function __construct(
        #[Assert\Length(max: 40)]
        public ?string $nom = null,
        public bool $recrute = false,
        public ?string $specialite = null,
        public bool $places = false,
        #[Assert\Positive]
        public int $page = 1,
    ) {}

    public function recherche(): string
    {
        return trim((string) $this->nom);
    }

    public function specialiteChoisie(): ?Specialite
    {
        return Specialite::tryFrom((string) $this->specialite);
    }

    public function estActif(): bool
    {
        return '' !== $this->recherche() || $this->recrute || null !== $this->specialiteChoisie() || $this->places;
    }

    public function parametres(int $page): array
    {
        return array_filter([
            'nom' => $this->recherche(),
            'recrute' => $this->recrute ? 1 : null,
            'specialite' => $this->specialiteChoisie()?->value,
            'places' => $this->places ? 1 : null,
            'page' => $page > 1 ? $page : null,
        ], static fn ($valeur) => null !== $valeur && '' !== $valeur);
    }
}
