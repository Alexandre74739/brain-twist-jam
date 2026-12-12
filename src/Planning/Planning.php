<?php

namespace App\Planning;

use App\Entity\Edition;

final readonly class Planning
{
    /**
     * @param list<PhasePlanning>   $phases
     * @param list<ElementPlanning> $elements
     */
    public function __construct(
        public Edition $edition,
        public \DateTimeImmutable $maintenant,
        public ?\DateTimeImmutable $lancement,
        public ?\DateTimeImmutable $resultats,
        public array $phases,
        public array $elements,
        public ?ElementPlanning $prochain,
        public bool $themeVisible,
    ) {
    }

    public function estVide(): bool
    {
        return null === $this->lancement;
    }

    public function aCommence(): bool
    {
        return null !== $this->lancement && $this->maintenant >= $this->lancement;
    }

    public function estTerminee(): bool
    {
        return null !== $this->resultats && $this->maintenant >= $this->resultats;
    }

    public function duree(): int
    {
        return $this->lancement->setTime(0, 0)->diff($this->resultats->setTime(0, 0))->days + 1;
    }

    public function jourCourant(): ?int
    {
        if (!$this->aCommence() || $this->estTerminee()) {
            return null;
        }

        return $this->lancement->setTime(0, 0)->diff($this->maintenant->setTime(0, 0))->days + 1;
    }

    public function joursAvantLancement(): int
    {
        return $this->maintenant->setTime(0, 0)->diff($this->lancement->setTime(0, 0))->days;
    }

    public function phaseCourante(): ?PhasePlanning
    {
        foreach ($this->phases as $phase) {
            if ($phase->enCours) {
                return $phase;
            }
        }

        return null;
    }
}
