<?php

namespace App\Jam;

use App\Entity\Equipe;
use Symfony\Component\Validator\Constraints as Assert;

final class NouveauLaureat
{
    #[Assert\NotNull(message: 'Choisis une équipe.')]
    public ?Equipe $equipe = null;

    #[Assert\NotNull(message: 'Choisis une récompense.')]
    public ?Recompense $recompense = null;
}
