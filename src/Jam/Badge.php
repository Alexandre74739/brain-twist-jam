<?php

namespace App\Jam;

enum Badge: int
{
    case GameDesign = 1;
    case DirectionArtistique = 2;
    case CampagneLancement = 4;
    case PriseDeRisque = 8;
    case CoupDeCoeur = 16;

    public function libelle(): string
    {
        return match ($this) {
            self::GameDesign => 'Meilleur game design',
            self::DirectionArtistique => 'Meilleure direction artistique',
            self::CampagneLancement => 'Meilleure campagne de lancement',
            self::PriseDeRisque => 'Meilleure prise de risque',
            self::CoupDeCoeur => 'Coup de cœur du jury',
        };
    }

    public function icone(): string
    {
        return match ($this) {
            self::GameDesign => 'game-icons:gamepad',
            self::DirectionArtistique => 'game-icons:palette',
            self::CampagneLancement => 'game-icons:megaphone',
            self::PriseDeRisque => 'game-icons:dice-fire',
            self::CoupDeCoeur => 'game-icons:heart-wings',
        };
    }

    public static function depuisCode(string $code): self
    {
        foreach (self::cases() as $badge) {
            if (strtolower($badge->name) === strtolower(str_replace(['-', '_'], '', $code))) {
                return $badge;
            }
        }

        throw new \InvalidArgumentException(\sprintf('Badge inconnu : %s.', $code));
    }

    public static function decoder(int $masque): array
    {
        return array_values(array_filter(self::cases(), static fn (self $badge) => 0 !== ($masque & $badge->value)));
    }

    public static function encoder(array $badges): int
    {
        return array_reduce($badges, static fn (int $masque, self $badge) => $masque | $badge->value, 0);
    }
}
