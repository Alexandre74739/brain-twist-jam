<?php

namespace App\Profil;

enum MotifSuppression: string
{
    case Demande = 'demande';
    case Inactivite = 'inactivite';
    case NonConfirme = 'non_confirme';
    case Admin = 'admin';
}
