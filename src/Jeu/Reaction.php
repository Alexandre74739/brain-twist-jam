<?php

namespace App\Jeu;

enum Reaction: string
{
    case Jaime = 'jaime';
    case Bravo = 'bravo';
    case Soutien = 'soutien';
    case Jadore = 'jadore';
    case Instructif = 'instructif';
    case Amusant = 'amusant';

    public function libelle(): string
    {
        return match ($this) {
            self::Jaime => 'J\'aime',
            self::Bravo => 'Bravo',
            self::Soutien => 'Soutien',
            self::Jadore => 'J\'adore',
            self::Instructif => 'Instructif',
            self::Amusant => 'Amusant',
        };
    }

    public function icone(): string
    {
        return match ($this) {
            self::Jaime => 'lucide:thumbs-up',
            self::Bravo => 'lucide:party-popper',
            self::Soutien => 'lucide:hand-heart',
            self::Jadore => 'lucide:heart',
            self::Instructif => 'lucide:lightbulb',
            self::Amusant => 'lucide:laugh',
        };
    }

    public function classesPastille(): string
    {
        return match ($this) {
            self::Jaime, self::Soutien => 'bg-violet text-papier',
            self::Bravo, self::Instructif => 'bg-bleu-twist text-encre',
            self::Jadore, self::Amusant => 'bg-rose text-papier',
        };
    }

    public function classeTexte(): string
    {
        return match ($this) {
            self::Jaime, self::Soutien => 'text-violet',
            self::Bravo, self::Instructif => 'text-encre',
            self::Jadore, self::Amusant => 'text-rose',
        };
    }
}
