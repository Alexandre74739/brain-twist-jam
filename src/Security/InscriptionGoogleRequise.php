<?php

namespace App\Security;

use Symfony\Component\Security\Core\Exception\AuthenticationException;

final class InscriptionGoogleRequise extends AuthenticationException
{
    public function __construct(
        public readonly ProfilGoogle $profil,
    ) {
        parent::__construct('Inscription à compléter.');
    }
}
