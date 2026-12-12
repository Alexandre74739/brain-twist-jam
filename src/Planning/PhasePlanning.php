<?php

namespace App\Planning;

final readonly class PhasePlanning
{
    /**
     * @param list<JourPlanning> $jours
     */
    public function __construct(
        public string $cle,
        public string $titre,
        public ?\DateTimeImmutable $debut,
        public ?\DateTimeImmutable $fin,
        public array $jours,
        public bool $enCours,
    ) {
    }
}
