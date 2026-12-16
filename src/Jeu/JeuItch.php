<?php

namespace App\Jeu;

final readonly class JeuItch
{
    public const int TAGS_MAX = 8;

    public function __construct(
        public string $titre,
        public ?string $accroche,
        public ?string $couverture,
        public array $tags = [],
        public array $genres = [],
    ) {}

    public static function depuisTableau(array $donnees): self
    {
        return new self(
            (string) $donnees['titre'],
            $donnees['accroche'] ?? null,
            $donnees['couverture'] ?? null,
            $donnees['tags'] ?? [],
            array_values(array_filter(array_map(static fn (string $genre) => Genre::tryFrom($genre), $donnees['genres'] ?? []))),
        );
    }

    public function versTableau(): array
    {
        return [
            'titre' => $this->titre,
            'accroche' => $this->accroche,
            'couverture' => $this->couverture,
            'tags' => $this->tags,
            'genres' => array_map(static fn (Genre $genre) => $genre->value, $this->genres),
        ];
    }
}
