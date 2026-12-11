<?php

namespace App\Statistiques;

enum Indicateur: string
{
    case Connexions = 'connexions';
    case Desinscriptions = 'desinscriptions';
}
