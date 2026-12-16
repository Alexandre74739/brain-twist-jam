<?php

namespace App\Jeu;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class FiltreJeux
{
    public function __construct(
        #[Assert\Length(max: 60)]
        public ?string $q = null,
        #[Assert\Count(max: 6)]
        public array $genres = [],
        public bool $selection = false,
        #[Assert\Positive]
        public int $page = 1,
    ) {}

    public function recherche(): string
    {
        return trim((string) $this->q);
    }

    public function genresChoisis(): array
    {
        return array_values(array_filter(
            Genre::cases(),
            fn (Genre $genre) => \in_array($genre->value, array_map('strval', $this->genres), true),
        ));
    }

    public function aChoisi(Genre $genre): bool
    {
        return \in_array($genre, $this->genresChoisis(), true);
    }

    public function estActif(): bool
    {
        return '' !== $this->recherche() || [] !== $this->genresChoisis() || $this->selection;
    }

    public function parametres(int $page): array
    {
        return array_filter([
            'q' => $this->recherche(),
            'genres' => array_map(static fn (Genre $genre) => $genre->value, $this->genresChoisis()) ?: null,
            'selection' => $this->selection ? 1 : null,
            'page' => $page > 1 ? $page : null,
        ], static fn ($valeur) => null !== $valeur && '' !== $valeur);
    }
}
