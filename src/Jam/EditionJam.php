<?php

namespace App\Jam;

final readonly class EditionJam
{
    private const array MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

    public function __construct(
        public int $annee,
        public ?\DateTimeImmutable $lancement = null,
        public ?\DateTimeImmutable $rendu = null,
    ) {
    }

    public function periode(): ?string
    {
        if (null === $this->lancement || null === $this->rendu) {
            return null;
        }

        if ($this->lancement->format('Y') !== $this->rendu->format('Y')) {
            return $this->mois($this->lancement).' '.$this->lancement->format('Y').' et '.$this->mois($this->rendu).' '.$this->rendu->format('Y');
        }

        if ($this->lancement->format('n') === $this->rendu->format('n')) {
            return $this->mois($this->rendu).' '.$this->rendu->format('Y');
        }

        return $this->mois($this->lancement).' et '.$this->mois($this->rendu).' '.$this->rendu->format('Y');
    }

    public function dates(): ?string
    {
        if (null === $this->lancement || null === $this->rendu) {
            return null;
        }

        $fin = $this->jour($this->rendu).' '.$this->mois($this->rendu).' '.$this->rendu->format('Y');

        if ($this->lancement->format('Y') !== $this->rendu->format('Y')) {
            return 'du '.$this->jour($this->lancement).' '.$this->mois($this->lancement).' '.$this->lancement->format('Y').' au '.$fin;
        }

        if ($this->lancement->format('n') === $this->rendu->format('n')) {
            return 'du '.$this->jour($this->lancement).' au '.$fin;
        }

        return 'du '.$this->jour($this->lancement).' '.$this->mois($this->lancement).' au '.$fin;
    }

    private function mois(\DateTimeImmutable $date): string
    {
        return self::MOIS[(int) $date->format('n') - 1];
    }

    private function jour(\DateTimeImmutable $date): string
    {
        return '1' === $date->format('j') ? '1er' : $date->format('j');
    }
}
