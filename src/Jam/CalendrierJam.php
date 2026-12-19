<?php

namespace App\Jam;

use App\Repository\EditionRepository;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Service\ResetInterface;
use Twig\Attribute\AsTwigFunction;

final class CalendrierJam implements ResetInterface
{
    public const int JOURS_CREATION = 14;

    private \DateTimeZone $fuseau;
    private ?EditionJam $edition = null;
    private bool $chargee = false;

    public function __construct(
        private readonly EditionRepository $editions,
        private readonly ClockInterface $horloge,
        #[Autowire('%app.fuseau_horaire%')] string $fuseau,
    ) {
        $this->fuseau = new \DateTimeZone($fuseau);
    }

    #[AsTwigFunction('edition_jam')]
    public function edition(): ?EditionJam
    {
        if (!$this->chargee) {
            $this->edition = $this->charger();
            $this->chargee = true;
        }

        return $this->edition;
    }

    #[AsTwigFunction('echeance_jam')]
    public function echeance(): ?EcheanceJam
    {
        $edition = $this->edition();

        if (null === $edition?->lancement) {
            return null;
        }

        if ($this->horloge->now() < $edition->lancement) {
            return new EcheanceJam($edition->lancement, 'Le thème tombe dans', 'La jam a commencé', false);
        }

        return new EcheanceJam($edition->rendu, 'Rendu des jeux dans', 'Les jeux sont rendus', true);
    }

    public function reset(): void
    {
        $this->edition = null;
        $this->chargee = false;
    }

    private function charger(): ?EditionJam
    {
        $edition = $this->editions->trouverEnCours();

        if (null === $edition) {
            return null;
        }

        $lancement = $edition->getThemeReveleLe()?->setTimezone($this->fuseau);

        return new EditionJam(
            $edition->getAnnee(),
            $lancement,
            $edition->getRenduLe()?->setTimezone($this->fuseau) ?? $lancement?->modify('+'.self::JOURS_CREATION.' days'),
        );
    }
}
