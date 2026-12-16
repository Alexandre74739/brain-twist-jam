<?php

namespace App\Jam;

enum Recompense: string
{
    case Premier = 'premier';
    case Deuxieme = 'deuxieme';
    case Troisieme = 'troisieme';
    case GameDesign = 'game-design';
    case DirectionArtistique = 'direction-artistique';
    case CampagneLancement = 'campagne-lancement';
    case PriseDeRisque = 'prise-de-risque';
    case CoupDeCoeur = 'coup-de-coeur';

    public static function depuis(?int $classement, array $badges): ?self
    {
        foreach (self::cases() as $recompense) {
            if (null !== $classement && $recompense->classement() === $classement) {
                return $recompense;
            }
            if (null !== $recompense->badge() && \in_array($recompense->badge(), $badges, true)) {
                return $recompense;
            }
        }

        return null;
    }

    public function classement(): ?int
    {
        return match ($this) {
            self::Premier => 1,
            self::Deuxieme => 2,
            self::Troisieme => 3,
            default => null,
        };
    }

    public function badge(): ?Badge
    {
        return match ($this) {
            self::GameDesign => Badge::GameDesign,
            self::DirectionArtistique => Badge::DirectionArtistique,
            self::CampagneLancement => Badge::CampagneLancement,
            self::PriseDeRisque => Badge::PriseDeRisque,
            self::CoupDeCoeur => Badge::CoupDeCoeur,
            default => null,
        };
    }

    public function estPodium(): bool
    {
        return null !== $this->classement();
    }

    public function libelle(): string
    {
        return match ($this) {
            self::Premier => '1re place',
            self::Deuxieme => '2e place',
            self::Troisieme => '3e place',
            default => $this->badge()->libelle(),
        };
    }
}
