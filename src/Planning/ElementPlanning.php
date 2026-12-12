<?php

namespace App\Planning;

final readonly class ElementPlanning
{
    public function __construct(
        public string $id,
        public string $titre,
        public ?string $description,
        public \DateTimeImmutable $debut,
        public ?\DateTimeImmutable $fin = null,
        public TypeEvenement $type = TypeEvenement::Evenement,
        public bool $masque = false,
    ) {
    }

    public function finEffective(): \DateTimeImmutable
    {
        return $this->fin ?? $this->debut;
    }

    public function surPlusieursJours(): bool
    {
        return $this->debut->format('Y-m-d') !== $this->finEffective()->format('Y-m-d');
    }
}
