<?php

namespace App\Jam;

use App\Repository\EditionRepository;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Attribute\AsTwigFunction;

final readonly class CompteAReboursJam
{
    private const int JOURS_CREATION = 14;

    public function __construct(
        private EditionRepository $editions,
        private ClockInterface $horloge,
        #[Autowire('%app.date_lancement%')] private string $dateLancement,
    ) {
    }

    #[AsTwigFunction('echeance_jam')]
    public function echeance(): EcheanceJam
    {
        $edition = $this->editions->trouverEnCours();
        $lancement = $edition?->getThemeReveleLe() ?? new \DateTimeImmutable($this->dateLancement);

        if ($this->horloge->now() < $lancement) {
            return new EcheanceJam($lancement, 'Le thème tombe dans', 'La jam a commencé', false);
        }

        return new EcheanceJam(
            $edition?->getRenduLe() ?? $lancement->modify('+'.self::JOURS_CREATION.' days'),
            'Rendu des jeux dans',
            'Les jeux sont rendus',
            true,
        );
    }
}
