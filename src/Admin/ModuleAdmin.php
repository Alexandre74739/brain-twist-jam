<?php

namespace App\Admin;

enum ModuleAdmin
{
    case Statistiques;
    case Editions;
    case Utilisateurs;

    public function libelle(): string
    {
        return match ($this) {
            self::Statistiques => 'Statistiques',
            self::Editions => 'Éditions et planning',
            self::Utilisateurs => 'Utilisateurs',
        };
    }

    public function icone(): string
    {
        return match ($this) {
            self::Statistiques => 'lucide:chart-column',
            self::Editions => 'lucide:calendar-days',
            self::Utilisateurs => 'lucide:user-cog',
        };
    }

    public function route(): string
    {
        return match ($this) {
            self::Statistiques => 'app_admin_statistiques',
            self::Editions => 'app_admin_editions',
            self::Utilisateurs => 'app_admin_utilisateurs',
        };
    }

    public function estActif(?string $routeCourante): bool
    {
        return match ($this) {
            self::Statistiques => 'app_admin_statistiques' === $routeCourante,
            self::Editions => null !== $routeCourante && (str_starts_with($routeCourante, 'app_admin_edition') || str_starts_with($routeCourante, 'app_admin_evenement')),
            self::Utilisateurs => null !== $routeCourante && str_starts_with($routeCourante, 'app_admin_utilisateur'),
        };
    }
}
