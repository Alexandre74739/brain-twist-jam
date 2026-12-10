<?php

namespace App\Equipe;

use App\Entity\Equipe;

interface AppartientAEquipe
{
    public function getEquipe(): ?Equipe;
}
