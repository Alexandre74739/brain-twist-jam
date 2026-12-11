<?php

namespace App\Admin;

enum Courbe: string
{
    case Inscriptions = 'inscriptions';
    case Connexions = 'connexions';
    case Desinscriptions = 'desinscriptions';
    case Equipes = 'equipes';

    public const PAR_DEFAUT = [self::Inscriptions, self::Connexions, self::Desinscriptions];

    public function libelle(): string
    {
        return match ($this) {
            self::Inscriptions => 'Inscriptions',
            self::Connexions => 'Utilisateurs connectés',
            self::Desinscriptions => 'Désinscriptions',
            self::Equipes => 'Équipes créées',
        };
    }

    public function couleur(): string
    {
        return match ($this) {
            self::Inscriptions => 'var(--violet)',
            self::Connexions => 'var(--vert)',
            self::Desinscriptions => 'var(--rose)',
            self::Equipes => 'var(--encre)',
        };
    }

    public function pointille(): bool
    {
        return self::Equipes === $this;
    }

    public static function depuisRequete(?string $valeur): array
    {
        if (null === $valeur) {
            return self::PAR_DEFAUT;
        }

        return array_values(array_filter(
            self::cases(),
            static fn (self $courbe): bool => \in_array($courbe->value, explode(',', $valeur), true),
        ));
    }

    public static function enRequete(array $courbes): ?string
    {
        if ($courbes == self::PAR_DEFAUT) {
            return null;
        }

        return implode(',', array_map(static fn (self $courbe): string => $courbe->value, $courbes)) ?: 'aucune';
    }
}
