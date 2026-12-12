<?php

namespace App\Planning;

use App\Entity\Edition;
use App\Entity\EvenementPlanning;
use App\Repository\EditionRepository;
use App\Repository\EvenementPlanningRepository;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class Calendrier
{
    private const int JOURS_CREATION = 14;
    private const int JOURS_VOTES = 7;

    private \DateTimeZone $fuseau;

    public function __construct(
        private EditionRepository $editions,
        private EvenementPlanningRepository $evenements,
        private ClockInterface $horloge,
        #[Autowire('%app.fuseau_horaire%')] string $fuseau,
    ) {
        $this->fuseau = new \DateTimeZone($fuseau);
    }

    public function construire(): ?Planning
    {
        $edition = $this->editions->trouverEnCours();

        if (null === $edition) {
            return null;
        }

        return $this->assembler($edition, $this->evenements->listerValidesPourEdition($edition), $this->horloge->now());
    }

    /**
     * @param list<EvenementPlanning> $evenements
     */
    public function assembler(Edition $edition, array $evenements, \DateTimeImmutable $maintenant): Planning
    {
        $maintenant = $maintenant->setTimezone($this->fuseau);
        $elements = $this->elements($edition, $evenements, $maintenant);
        $lancement = $edition->getThemeReveleLe()?->setTimezone($this->fuseau) ?? ($elements[0] ?? null)?->debut;

        if (null === $lancement) {
            return new Planning($edition, $maintenant, null, null, [], [], null, false);
        }

        $rendu = $edition->getRenduLe()?->setTimezone($this->fuseau) ?? $lancement->modify('+'.self::JOURS_CREATION.' days');
        $resultats = $edition->getResultatsLe()?->setTimezone($this->fuseau) ?? $rendu->modify('+'.self::JOURS_VOTES.' days');

        $phases = array_values(array_filter([
            $this->phase('avant', 'Avant la jam', null, $lancement, $elements, $maintenant),
            $this->phase('creation', 'Création', $lancement, $rendu, $elements, $maintenant),
            $this->phase('votes', 'Votes du jury', $rendu, $resultats, $elements, $maintenant),
            $this->phase('resultats', 'Résultats', $resultats, null, $elements, $maintenant),
        ], static fn (PhasePlanning $phase) => 'avant' !== $phase->cle || [] !== $phase->jours));

        $prochain = null;
        foreach ($elements as $element) {
            if ($element->debut > $maintenant) {
                $prochain = $element;
                break;
            }
        }

        return new Planning(
            edition: $edition,
            maintenant: $maintenant,
            lancement: $lancement,
            resultats: $resultats,
            phases: $phases,
            elements: $elements,
            prochain: $prochain,
            themeVisible: $edition->themeVisibleA($maintenant),
        );
    }

    /**
     * @param list<EvenementPlanning> $evenements
     *
     * @return list<ElementPlanning>
     */
    private function elements(Edition $edition, array $evenements, \DateTimeImmutable $maintenant): array
    {
        $elements = array_map(function (EvenementPlanning $evenement) use ($maintenant) {
            $masque = $evenement->getType()->estCacheAvantDebut() && $evenement->getDebutLe() > $maintenant;

            return new ElementPlanning(
                id: 'evenement-'.$evenement->getId(),
                titre: (string) $evenement->getTitre(),
                description: $masque ? null : $evenement->getDescription(),
                debut: $evenement->getDebutLe()->setTimezone($this->fuseau),
                fin: $evenement->getFinLe()?->setTimezone($this->fuseau),
                type: $evenement->getType(),
                masque: $masque,
            );
        }, $evenements);

        if (null !== $edition->getThemeReveleLe()) {
            $elements[] = new ElementPlanning(
                id: 'theme',
                titre: 'Révélation du thème',
                description: $edition->themeVisibleA($maintenant)
                    ? 'Le thème de cette édition est « '.$edition->getTheme().' ». À toi de jouer !'
                    : 'Le thème tombe à cette heure-là, pour toutes les équipes en même temps. Le chrono démarre avec lui.',
                debut: $edition->getThemeReveleLe()->setTimezone($this->fuseau),
                type: TypeEvenement::Annonce,
            );
        }

        usort($elements, static fn (ElementPlanning $a, ElementPlanning $b) => $a->debut <=> $b->debut);

        return $elements;
    }

    /**
     * @param list<ElementPlanning> $elements
     */
    private function phase(string $cle, string $titre, ?\DateTimeImmutable $debut, ?\DateTimeImmutable $fin, array $elements, \DateTimeImmutable $maintenant): PhasePlanning
    {
        $dans = static fn (\DateTimeImmutable $instant) => (null === $debut || $instant >= $debut) && (null === $fin || $instant < $fin);
        $aujourdHui = $maintenant->setTime(0, 0);
        $parJour = [];

        foreach ($elements as $element) {
            if ($dans($element->debut)) {
                $parJour[$element->debut->format('Y-m-d')][] = $element;
            }
        }

        if ($dans($maintenant) && null !== $debut) {
            $parJour[$aujourdHui->format('Y-m-d')] ??= [];
        }

        ksort($parJour);
        $jours = [];

        foreach ($parJour as $date => $elementsDuJour) {
            $jour = new \DateTimeImmutable($date, $this->fuseau);
            $jours[] = new JourPlanning($jour, $jour == $aujourdHui, $jour < $aujourdHui, $elementsDuJour);
        }

        return new PhasePlanning($cle, $titre, $debut, $fin, $jours, null !== $debut && $dans($maintenant));
    }
}
