<?php

namespace App\Admin;

enum Periode: string
{
    case Semaine = '7j';
    case Mois = '30j';
    case Annee = '1an';
    case Tout = 'tout';

    public function libelle(): string
    {
        return match ($this) {
            self::Semaine => '7 jours',
            self::Mois => '30 jours',
            self::Annee => '1 an',
            self::Tout => 'Depuis le début',
        };
    }

    public function enToutesLettres(): string
    {
        return match ($this) {
            self::Semaine => 'ces 7 derniers jours',
            self::Mois => 'ces 30 derniers jours',
            self::Annee => 'cette dernière année',
            self::Tout => 'depuis l\'ouverture des inscriptions',
        };
    }

    public function debut(\DateTimeImmutable $maintenant): ?\DateTimeImmutable
    {
        $paris = new \DateTimeZone('Europe/Paris');

        return match ($this) {
            self::Semaine => $maintenant->setTimezone($paris)->modify('-6 days midnight'),
            self::Mois => $maintenant->setTimezone($paris)->modify('-29 days midnight'),
            self::Annee => $maintenant->setTimezone($paris)->modify('-1 year +1 day midnight'),
            self::Tout => null,
        };
    }
}
