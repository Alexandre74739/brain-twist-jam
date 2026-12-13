<?php

namespace App\Actu;

use App\Entity\Actu;
use App\Planning\TypeEvenement;

final readonly class ElementFil
{
    public function __construct(
        public string $id,
        public \DateTimeImmutable $date,
        public string $titre,
        public ?string $texte,
        public ?TypeEvenement $type = null,
        public ?Actu $actu = null,
        public ?int $evenement = null,
    ) {
    }

    public function categorie(): string
    {
        return $this->type?->value ?? FilActus::CATEGORIE_ACTU;
    }
}
