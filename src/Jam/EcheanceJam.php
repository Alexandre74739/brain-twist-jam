<?php

namespace App\Jam;

final readonly class EcheanceJam
{
    public function __construct(
        public \DateTimeImmutable $cible,
        public string $titre,
        public string $titreTermine,
        public bool $jamLancee,
    ) {
    }
}
