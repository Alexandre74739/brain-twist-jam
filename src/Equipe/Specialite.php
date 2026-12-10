<?php

namespace App\Equipe;

enum Specialite: string
{
    case Dev = 'dev';
    case Design = 'design';
    case Marketing = 'marketing';

    public function libelle(): string
    {
        return match ($this) {
            self::Dev => 'Dev',
            self::Design => 'Design',
            self::Marketing => 'Marketing',
        };
    }

    public function classesBadge(): string
    {
        return match ($this) {
            self::Dev => 'bg-vert text-encre',
            self::Design => 'bg-rose text-papier',
            self::Marketing => 'bg-violet text-papier',
        };
    }
}
