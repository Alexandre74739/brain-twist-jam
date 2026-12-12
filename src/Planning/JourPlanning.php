<?php

namespace App\Planning;

final readonly class JourPlanning
{
    /**
     * @param list<ElementPlanning> $elements
     */
    public function __construct(
        public \DateTimeImmutable $date,
        public bool $aujourdHui,
        public bool $passe,
        public array $elements,
    ) {
    }
}
