<?php

namespace App\Equipe;

enum CategorieDocument: string
{
    case Jury = 'jury';
    case GameDesign = 'game_design';
    case Graphismes = 'graphismes';
    case Son = 'son';
    case Technique = 'technique';
    case Marketing = 'marketing';
    case Organisation = 'organisation';
    case Autre = 'autre';

    public function libelle(): string
    {
        return match ($this) {
            self::Jury => 'Pour le jury',
            self::GameDesign => 'Game design',
            self::Graphismes => 'Graphismes',
            self::Son => 'Son et musique',
            self::Technique => 'Technique',
            self::Marketing => 'Marketing',
            self::Organisation => 'Organisation',
            self::Autre => 'Autres',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Jury => 'Pitch, présentation du jeu, notes d\'intention, intégration des twists.',
            self::GameDesign => 'GDD, mécaniques, niveaux, idées en vrac.',
            self::Graphismes => 'Moodboard, charte, maquettes, références visuelles.',
            self::Son => 'Ambiances, bruitages, listes de sons et crédits.',
            self::Technique => 'Architecture, contrôles, notes de build, bugs connus.',
            self::Marketing => 'Visuels, textes de la page itch.io, posts pour les réseaux.',
            self::Organisation => 'Planning, répartition des tâches, comptes rendus.',
            self::Autre => 'Tout ce qui ne rentre pas ailleurs.',
        };
    }

    public function icone(): string
    {
        return match ($this) {
            self::Jury => 'lucide:presentation',
            self::GameDesign => 'lucide:puzzle',
            self::Graphismes => 'lucide:palette',
            self::Son => 'lucide:music',
            self::Technique => 'lucide:code-xml',
            self::Marketing => 'lucide:megaphone',
            self::Organisation => 'lucide:calendar-check',
            self::Autre => 'lucide:folder',
        };
    }
}
