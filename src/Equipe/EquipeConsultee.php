<?php

namespace App\Equipe;

use Symfony\Component\HttpKernel\Attribute\ValueResolver;

#[\Attribute(\Attribute::TARGET_PARAMETER)]
final class EquipeConsultee extends ValueResolver
{
    public function __construct()
    {
        parent::__construct(EquipeConsulteeResolver::class);
    }
}
