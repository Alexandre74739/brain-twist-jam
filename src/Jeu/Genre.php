<?php

namespace App\Jeu;

enum Genre: string
{
    case Action = 'action';
    case Aventure = 'aventure';
    case Reflexion = 'reflexion';
    case Narratif = 'narratif';
    case Horreur = 'horreur';
    case Detente = 'detente';

    public function libelle(): string
    {
        return match ($this) {
            self::Action => 'Action',
            self::Aventure => 'Aventure',
            self::Reflexion => 'Réflexion',
            self::Narratif => 'Narratif',
            self::Horreur => 'Horreur',
            self::Detente => 'Détente',
        };
    }

    public function motsCles(): array
    {
        return match ($this) {
            self::Action => ['action', 'shooter', 'bullet hell', 'fighting', 'hack and slash', 'beat \'em up', 'shoot \'em up', 'fps', 'twin stick', 'platformer', 'precision platformer', 'racing', 'arcade', 'runner'],
            self::Aventure => ['adventure', 'exploration', 'rpg', 'role playing', 'dungeon crawler', 'metroidvania', 'open world', 'roguelike', 'roguelite', 'survival'],
            self::Reflexion => ['puzzle', 'puzzle-platformer', 'logic', 'nonogram', 'escape game', 'escape room', 'match 3', 'sokoban', 'point & click', 'strategy', 'tower defense', 'card game', 'deck building', 'turn-based', 'tactical', 'board game'],
            self::Narratif => ['interactive fiction', 'visual novel', 'story rich', 'narrative', 'text adventure', 'text based', 'bitsy', 'dating sim', 'walking simulator', 'twine'],
            self::Horreur => ['horror', 'survival horror', 'psychological horror', 'creepy', 'spooky'],
            self::Detente => ['clicker', 'idle', 'incremental', 'endless', 'cozy', 'relaxing', 'simulation', 'physics', 'sandbox', 'farming', 'cooking', 'management', 'rhythm', 'sports', 'educational', 'virtual reality (vr)'],
        };
    }

    public static function depuisTags(array $tags): array
    {
        $tags = array_map(static fn (string $tag) => mb_strtolower($tag), $tags);

        return array_values(array_filter(
            self::cases(),
            static fn (self $genre) => [] !== array_intersect($genre->motsCles(), $tags),
        ));
    }
}
