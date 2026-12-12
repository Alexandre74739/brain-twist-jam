<?php

namespace App\Security;

enum Role: string
{
    public const string PARTICIPANT = 'ROLE_PARTICIPANT';

    case Admin = 'ROLE_ADMIN';
    case Jury = 'ROLE_JURY';
    case Partenaire = 'ROLE_PARTENAIRE';

    public static function depuisCode(string $code): self
    {
        return self::tryFrom('ROLE_' . mb_strtoupper(trim($code)))
            ?? throw new \InvalidArgumentException(\sprintf('Rôle « %s » inconnu. Rôles possibles : admin, jury, partenaire.', $code));
    }

    public function libelle(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Jury => 'Jury',
            self::Partenaire => 'Partenaire',
        };
    }
}
