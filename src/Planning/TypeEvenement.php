<?php

namespace App\Planning;

enum TypeEvenement: string
{
    case Evenement = 'evenement';
    case Twist = 'twist';
    case Annonce = 'annonce';
    case Resultats = 'resultats';

    public function libelle(): string
    {
        return match ($this) {
            self::Evenement => 'Événement',
            self::Twist => 'Twist',
            self::Annonce => 'Annonce',
            self::Resultats => 'Résultats et votes',
        };
    }

    public function icone(): string
    {
        return match ($this) {
            self::Evenement => 'lucide:calendar-clock',
            self::Twist => 'spirale',
            self::Annonce => 'lucide:megaphone',
            self::Resultats => 'lucide:trophy',
        };
    }

    public function estCacheAvantDebut(): bool
    {
        return self::Twist === $this;
    }
}
