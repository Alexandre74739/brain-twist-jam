<?php

namespace App\Profil;

final readonly class RapportPurge
{
    public function __construct(
        public int $nonConfirmesSupprimes,
        public int $inactifsSupprimes,
        public int $inactifsAvertis,
    ) {}
}
