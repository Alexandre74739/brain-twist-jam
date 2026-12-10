<?php

namespace App\Equipe;

enum ZoneEquipe: string
{
    case Entete = 'entete';
    case Membres = 'membres';
    case Quitter = 'quitter';
    case Inviter = 'inviter';
    case Informations = 'informations';
    case Documents = 'documents';

    public function gabarit(): string
    {
        return match ($this) {
            self::Documents => 'mon_equipe/_documents_liste.html.twig',
            default => 'mon_equipe/_'.$this->value.'.html.twig',
        };
    }

    public static function depuisListe(string $liste): array
    {
        return array_values(array_unique(array_filter(
            array_map(static fn (string $nom) => self::tryFrom(trim($nom)), explode(',', $liste)),
        ), \SORT_REGULAR));
    }
}
