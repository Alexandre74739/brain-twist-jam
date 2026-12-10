<?php

namespace App\Equipe;

enum TypeImage: string
{
    case Banniere = 'banniere';
    case Logo = 'logo';

    public function libelle(): string
    {
        return match ($this) {
            self::Banniere => 'bannière',
            self::Logo => 'logo',
        };
    }

    public function largeur(): int
    {
        return match ($this) {
            self::Banniere => 1600,
            self::Logo => 256,
        };
    }

    public function hauteur(): int
    {
        return match ($this) {
            self::Banniere => 400,
            self::Logo => 256,
        };
    }
}
